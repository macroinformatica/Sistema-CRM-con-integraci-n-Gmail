<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactModel extends Model
{
    protected $table            = 'contacts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'import_batch_id', 'first_name', 'last_name', 'email', 'email_valid',
        'phone', 'company', 'job_title', 'country', 'language', 'status',
        'consent_status', 'consent_source', 'consent_date', 'consent_ip',
        'dedupe_hash', 'custom_fields', 'notes', 'last_engagement_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'email'          => 'required|max_length[255]|valid_email',
        'status'         => 'permit_empty|in_list[active,unsubscribed,bounced,invalid,suppressed]',
        'consent_status' => 'permit_empty|in_list[unknown,granted,revoked,not_required]',
        'phone'          => 'permit_empty|max_length[50]',
    ];

    protected $validationMessages = [
        'email' => [
            'valid_email' => 'El formato del correo no es valido.',
            'required'    => 'El correo es obligatorio.',
        ],
    ];

    protected $beforeInsert = ['normalizeEmail', 'setDedupeHash'];
    protected $beforeUpdate = ['normalizeEmail', 'setDedupeHash'];

    /**
     * Normaliza el email (trim + minusculas) para que la deteccion de
     * duplicados y el UNIQUE de base de datos sean confiables, sin
     * importar como venga escrito en el Excel original.
     */
    protected function normalizeEmail(array $data): array
    {
        if (isset($data['data']['email'])) {
            $data['data']['email'] = strtolower(trim($data['data']['email']));
        }

        return $data;
    }

    /**
     * Calcula un hash estable a partir del email normalizado, usado por
     * el proceso de deteccion de duplicados para comparar rapido sin
     * tener que normalizar en cada consulta.
     */
    protected function setDedupeHash(array $data): array
    {
        if (isset($data['data']['email'])) {
            $data['data']['dedupe_hash'] = hash('sha256', $data['data']['email']);
        }

        return $data;
    }

    /**
     * Valida estructuralmente un email (sintaxis) sin garantizar que la
     * casilla exista realmente. Uso: proceso de importacion.
     */
    public static function isStructurallyValidEmail(string $email): bool
    {
        return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }

    /**
     * Contactos elegibles para recibir una campana: activos, con
     * consentimiento valido (si se requiere) y que no esten en la
     * lista de supresion. La lista de supresion se valida aparte por
     * SuppressionListModel en el momento del envio, como segunda
     * barrera independiente.
     */
    public function eligibleForCampaign(bool $requiresConsent = true)
    {
        $builder = $this->where('status', 'active')->where('email_valid', true);

        if ($requiresConsent) {
            $builder->where('consent_status', 'granted');
        }

        return $builder;
    }
}
