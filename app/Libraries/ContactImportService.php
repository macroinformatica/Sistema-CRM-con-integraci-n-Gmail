<?php

namespace App\Libraries;

use App\Models\ContactActivityLogModel;
use App\Models\ContactDuplicateModel;
use App\Models\ContactImportBatchModel;
use App\Models\ContactImportErrorModel;
use App\Models\ContactModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Capa 2 - Importacion y limpieza de contactos desde Excel/CSV.
 *
 * Responsabilidades (requisitos #1, #2, #3, #4, #5):
 *  - Leer .xlsx / .xls / .csv con PhpSpreadsheet.
 *  - Reconocer columnas por nombre (tolerante a acentos/mayusculas/orden).
 *  - Normalizar y validar estructuralmente el email de cada fila.
 *  - Detectar duplicados: dentro del propio archivo y contra la base de
 *    datos existente (por email exacto), y ademas encolar posibles
 *    duplicados aproximados (nombre+empresa) para revision humana.
 *  - Registrar el consentimiento si el archivo trae una columna para ello.
 *  - Dejar todo insertado en PostgreSQL/MySQL (nunca en Gmail).
 *
 * No hace nada relacionado con el envio de correos: esa es la Capa 4.
 */
class ContactImportService
{
    /** Alias de encabezados aceptados por campo (se normalizan sin acentos/espacios). */
    private const FIELD_ALIASES = [
        'email'      => ['email', 'correo', 'correo electronico', 'e-mail', 'mail'],
        'first_name' => ['nombre', 'nombres', 'first name', 'firstname'],
        'last_name'  => ['apellido', 'apellidos', 'last name', 'lastname'],
        'phone'      => ['telefono', 'teléfono', 'celular', 'phone', 'movil', 'móvil'],
        'company'    => ['empresa', 'company', 'organizacion', 'organización'],
        'job_title'  => ['cargo', 'puesto', 'job title', 'jobtitle', 'position'],
        'country'    => ['pais', 'país', 'country'],
        'consent'    => ['consentimiento', 'consent', 'permiso', 'autorizacion', 'autorización'],
    ];

    private ContactModel $contactModel;
    private ContactImportBatchModel $batchModel;
    private ContactImportErrorModel $errorModel;
    private ContactActivityLogModel $activityModel;
    private ContactDuplicateModel $duplicateModel;

    public function __construct()
    {
        $this->contactModel   = model(ContactModel::class);
        $this->batchModel     = model(ContactImportBatchModel::class);
        $this->errorModel     = model(ContactImportErrorModel::class);
        $this->activityModel  = model(ContactActivityLogModel::class);
        $this->duplicateModel = model(ContactDuplicateModel::class);
    }

    /**
     * Procesa un archivo ya subido al disco y devuelve el resumen del lote.
     */
    public function import(string $filePath, string $originalFilename, ?int $userId = null): array
    {
        $batchId = $this->batchModel->insert([
            'original_filename' => $originalFilename,
            'stored_path'       => $filePath,
            'imported_by'       => $userId,
            'status'            => 'processing',
            'started_at'        => date('Y-m-d H:i:s'),
        ], true);

        try {
            $rows = $this->readRows($filePath);
        } catch (\Throwable $e) {
            $this->finishBatch($batchId, 'failed', 'No se pudo leer el archivo: ' . $e->getMessage());
            return $this->summary($batchId);
        }

        if (count($rows) < 2) {
            $this->finishBatch($batchId, 'failed', 'El archivo no tiene filas de datos debajo del encabezado.');
            return $this->summary($batchId);
        }

        $headerRow  = array_shift($rows);
        $columnMap  = $this->mapColumns($headerRow);

        if (! isset($columnMap['email'])) {
            $this->finishBatch(
                $batchId,
                'failed',
                'No se encontro una columna de correo electronico. Encabezados esperados: email, correo, correo electronico.'
            );
            return $this->summary($batchId);
        }

        [$total, $valid, $invalid, $duplicate] = $this->processRows($rows, $columnMap, $batchId, $originalFilename, $userId);

        $status = $invalid > 0 ? 'completed_with_errors' : 'completed';
        $this->batchModel->update($batchId, [
            'total_rows'     => $total,
            'valid_rows'     => $valid,
            'invalid_rows'   => $invalid,
            'duplicate_rows' => $duplicate,
            'status'         => $status,
            'finished_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->detectFuzzyDuplicates($batchId);

        return $this->summary($batchId);
    }

    public function summary(int $batchId): array
    {
        return [
            'batch'  => $this->batchModel->find($batchId),
            'errors' => $this->errorModel->where('batch_id', $batchId)->orderBy('id', 'asc')->findAll(200),
        ];
    }

    private function readRows(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();

        // Filas y columnas indexadas numericamente desde 0, sin fusionar celdas combinadas.
        return $sheet->toArray(null, true, true, false);
    }

    private function processRows(array $rows, array $columnMap, int $batchId, string $originalFilename, ?int $userId): array
    {
        $total = 0;
        $valid = 0;
        $invalid = 0;
        $duplicate = 0;
        $seenInFile = [];

        foreach ($rows as $i => $row) {
            $rowNumber = $i + 2; // +1 por el encabezado, +1 para numeracion humana desde 1

            if ($this->isRowEmpty($row)) {
                continue;
            }
            $total++;

            $data  = $this->extractRowData($row, $columnMap);
            $email = strtolower(trim((string) ($data['email'] ?? '')));

            if ($email === '') {
                $invalid++;
                $this->logError($batchId, $rowNumber, $row, 'missing_required_field', 'Falta el correo electronico.');
                continue;
            }

            if (! ContactModel::isStructurallyValidEmail($email)) {
                $invalid++;
                $this->logError($batchId, $rowNumber, $row, 'invalid_email', "El correo \"{$email}\" no tiene un formato valido.");
                continue;
            }

            if (isset($seenInFile[$email])) {
                $duplicate++;
                $this->logError($batchId, $rowNumber, $row, 'duplicate_in_file', "El correo \"{$email}\" aparece mas de una vez en este archivo.");
                continue;
            }
            $seenInFile[$email] = true;

            $existing = $this->contactModel->findByEmail($email);

            if ($existing) {
                $duplicate++;
                $this->mergeIntoExisting($existing, $data, $rowNumber, $originalFilename, $userId);
                $this->logError($batchId, $rowNumber, $row, 'duplicate_in_db', "El correo \"{$email}\" ya existe en la base de datos (contacto #{$existing['id']}).");
                continue;
            }

            $newId = $this->insertContact($data, $email, $batchId, $originalFilename, $userId, $rowNumber);

            if ($newId === null) {
                $invalid++;
                $this->logError($batchId, $rowNumber, $row, 'other', implode(' ', $this->contactModel->errors() ?? []));
                continue;
            }

            $valid++;
        }

        return [$total, $valid, $invalid, $duplicate];
    }

    private function insertContact(array $data, string $email, int $batchId, string $originalFilename, ?int $userId, int $rowNumber): ?int
    {
        $consentInfo = $this->resolveConsent($data['consent'] ?? null, $originalFilename);

        $contactData = array_merge([
            'import_batch_id' => $batchId,
            'first_name'      => $this->blankToNull($data['first_name'] ?? null),
            'last_name'       => $this->blankToNull($data['last_name'] ?? null),
            'email'           => $email,
            'email_valid'     => true,
            'phone'           => $this->blankToNull($data['phone'] ?? null),
            'company'         => $this->blankToNull($data['company'] ?? null),
            'job_title'       => $this->blankToNull($data['job_title'] ?? null),
            'country'         => $this->blankToNull($data['country'] ?? null),
            'status'          => 'active',
        ], $consentInfo);

        if (! $this->contactModel->insert($contactData)) {
            return null;
        }

        $newId = $this->contactModel->getInsertID();

        $this->activityModel->log(
            $newId,
            'imported',
            "Importado desde \"{$originalFilename}\", fila {$rowNumber}.",
            ['performed_by' => $userId]
        );

        return $newId;
    }

    /**
     * Cuando el email ya existe, no se sobreescribe con datos en blanco:
     * solo se completan campos que estaban vacios en el contacto existente.
     */
    private function mergeIntoExisting(array $existing, array $data, int $rowNumber, string $originalFilename, ?int $userId): void
    {
        $fillable = ['first_name', 'last_name', 'phone', 'company', 'job_title', 'country'];
        $update = [];

        foreach ($fillable as $field) {
            $newValue = $this->blankToNull($data[$field] ?? null);
            if ($newValue !== null && empty($existing[$field])) {
                $update[$field] = $newValue;
            }
        }

        if ($update !== []) {
            $this->contactModel->update($existing['id'], $update);
        }

        $this->activityModel->log(
            $existing['id'],
            'import_matched_existing',
            "Fila {$rowNumber} de \"{$originalFilename}\" coincide con este contacto; se completaron campos vacios.",
            ['performed_by' => $userId]
        );
    }

    private function resolveConsent(mixed $rawValue, string $filename): array
    {
        if ($rawValue === null || trim((string) $rawValue) === '') {
            return ['consent_status' => 'unknown'];
        }

        $normalized  = strtolower(trim((string) $rawValue));
        $affirmative = ['si', 'sí', 'yes', '1', 'true', 'x', 'otorgado', 'granted'];
        $negative    = ['no', '0', 'false', 'revocado', 'revoked'];

        if (in_array($normalized, $affirmative, true)) {
            return [
                'consent_status' => 'granted',
                'consent_source' => "Importacion: {$filename}",
                'consent_date'   => date('Y-m-d H:i:s'),
            ];
        }

        if (in_array($normalized, $negative, true)) {
            return [
                'consent_status' => 'revoked',
                'consent_source' => "Importacion: {$filename}",
                'consent_date'   => date('Y-m-d H:i:s'),
            ];
        }

        return ['consent_status' => 'unknown'];
    }

    /**
     * Encola posibles duplicados aproximados (mismo apellido + misma
     * empresa) entre los contactos recien importados y el resto de la
     * base, para revision humana en contact_duplicates. No fusiona nada
     * automaticamente.
     */
    private function detectFuzzyDuplicates(int $batchId): void
    {
        $newContacts = $this->contactModel->where('import_batch_id', $batchId)->findAll();

        foreach ($newContacts as $contact) {
            if (empty($contact['last_name']) || empty($contact['company'])) {
                continue;
            }

            $candidates = $this->contactModel
                ->where('id !=', $contact['id'])
                ->where('last_name', trim($contact['last_name']))
                ->where('company', trim($contact['company']))
                ->findAll();

            foreach ($candidates as $candidate) {
                $alreadyQueued = $this->duplicateModel
                    ->groupStart()
                        ->where('contact_id', $contact['id'])
                        ->where('duplicate_of_contact_id', $candidate['id'])
                    ->groupEnd()
                    ->orGroupStart()
                        ->where('contact_id', $candidate['id'])
                        ->where('duplicate_of_contact_id', $contact['id'])
                    ->groupEnd()
                    ->first();

                if (! $alreadyQueued) {
                    $this->duplicateModel->insert([
                        'contact_id'              => $contact['id'],
                        'duplicate_of_contact_id' => $candidate['id'],
                        'match_type'              => 'name_company_fuzzy',
                        'confidence_score'        => 60.00,
                        'status'                  => 'pending',
                    ]);
                }
            }
        }
    }

    private function mapColumns(array $headerRow): array
    {
        $map = [];

        foreach ($headerRow as $index => $header) {
            $normalizedHeader = $this->normalizeHeader((string) $header);

            foreach (self::FIELD_ALIASES as $field => $aliases) {
                if (isset($map[$field])) {
                    continue;
                }
                foreach ($aliases as $alias) {
                    if ($this->normalizeHeader($alias) === $normalizedHeader) {
                        $map[$field] = $index;
                        break;
                    }
                }
            }
        }

        return $map;
    }

    /** Quita acentos, pasa a minusculas y deja solo [a-z0-9] para comparar encabezados de forma tolerante. */
    private function normalizeHeader(string $text): string
    {
        $text = trim($text);
        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if ($decomposed !== false) {
                $text = preg_replace('/\p{Mn}/u', '', $decomposed);
            }
        }
        $text = strtolower($text);

        return preg_replace('/[^a-z0-9]+/', '', $text) ?? '';
    }

    private function extractRowData(array $row, array $columnMap): array
    {
        $data = [];
        foreach ($columnMap as $field => $index) {
            $value = $row[$index] ?? null;
            $data[$field] = is_string($value) ? trim($value) : $value;
        }

        return $data;
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (is_string($value) && trim($value) !== '') {
                return false;
            }
            if (! is_string($value) && $value !== null) {
                return false;
            }
        }

        return true;
    }

    private function blankToNull(mixed $value): mixed
    {
        if (is_string($value) && trim($value) === '') {
            return null;
        }

        return $value;
    }

    private function logError(int $batchId, int $rowNumber, array $rawRow, string $errorType, string $message): void
    {
        $this->errorModel->insert([
            'batch_id'      => $batchId,
            'row_number'    => $rowNumber,
            'raw_data'      => json_encode($rawRow, JSON_UNESCAPED_UNICODE),
            'error_type'    => $errorType,
            'error_message' => $message,
        ]);
    }

    private function finishBatch(int $batchId, string $status, string $errorSummary): void
    {
        $this->batchModel->update($batchId, [
            'status'        => $status,
            'error_summary' => $errorSummary,
            'finished_at'   => date('Y-m-d H:i:s'),
        ]);
    }
}
