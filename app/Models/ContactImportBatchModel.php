<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactImportBatchModel extends Model
{
    protected $table            = 'contact_import_batches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'original_filename', 'stored_path', 'imported_by', 'total_rows',
        'valid_rows', 'invalid_rows', 'duplicate_rows', 'status',
        'error_summary', 'started_at', 'finished_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
