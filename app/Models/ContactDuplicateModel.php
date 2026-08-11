<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactDuplicateModel extends Model
{
    protected $table            = 'contact_duplicates';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'contact_id', 'duplicate_of_contact_id', 'match_type',
        'confidence_score', 'status', 'reviewed_by', 'reviewed_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
