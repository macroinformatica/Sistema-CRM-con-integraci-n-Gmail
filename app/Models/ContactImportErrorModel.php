<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactImportErrorModel extends Model
{
    protected $table            = 'contact_import_errors';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'batch_id', 'row_number', 'raw_data', 'error_type', 'error_message',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
