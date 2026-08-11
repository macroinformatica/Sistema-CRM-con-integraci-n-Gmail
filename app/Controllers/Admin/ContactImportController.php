<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ContactImportService;
use App\Models\ContactImportBatchModel;
use App\Models\ContactImportErrorModel;

class ContactImportController extends BaseController
{
    /** Historial de lotes de importacion. */
    public function index()
    {
        $batchModel = model(ContactImportBatchModel::class);

        $batches = $batchModel->orderBy('id', 'desc')->paginate(15);

        return view('admin/contacts/import_index', [
            'title'   => 'Importaciones de contactos',
            'batches' => $batches,
            'pager'   => $batchModel->pager,
        ]);
    }

    /** Formulario para subir un Excel/CSV. */
    public function form()
    {
        return view('admin/contacts/import_form', [
            'title' => 'Importar contactos',
        ]);
    }

    /** Procesa el archivo subido. */
    public function upload()
    {
        $rules = [
            'archivo' => [
                'label' => 'Archivo',
                'rules' => 'uploaded[archivo]|max_size[archivo,10240]|ext_in[archivo,xlsx,xls,csv]',
                'errors' => [
                    'uploaded' => 'Debes seleccionar un archivo.',
                    'ext_in'   => 'El archivo debe ser .xlsx, .xls o .csv.',
                    'max_size' => 'El archivo no puede superar 10 MB.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('contactos/importar'))
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $file = $this->request->getFile('archivo');

        $destination = WRITEPATH . 'uploads/contacts';
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($destination, $newName);
        $storedPath = $destination . DIRECTORY_SEPARATOR . $newName;

        $service = new ContactImportService();
        $result  = $service->import($storedPath, $file->getClientName(), session('user_id'));

        if (empty($result['batch'])) {
            return redirect()->to(site_url('contactos/importar'))
                ->with('error', 'No se pudo procesar el archivo.');
        }

        return redirect()->to(site_url('contactos/importar/reporte/' . $result['batch']['id']))
            ->with('success', 'Importacion procesada.');
    }

    /** Reporte de un lote: totales y detalle de filas con error. */
    public function report($batchId = null)
    {
        $batchModel = model(ContactImportBatchModel::class);
        $errorModel = model(ContactImportErrorModel::class);

        $batch = $batchModel->find((int) $batchId);

        if (! $batch) {
            return redirect()->to(site_url('contactos/importar'))
                ->with('error', 'Esa importacion no existe.');
        }

        $errors = $errorModel->where('batch_id', $batch['id'])->orderBy('id', 'asc')->paginate(50);

        return view('admin/contacts/import_report', [
            'title'  => 'Reporte de importacion',
            'batch'  => $batch,
            'errors' => $errors,
            'pager'  => $errorModel->pager,
        ]);
    }
}
