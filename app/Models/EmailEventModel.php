<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailEventModel extends Model
{
    protected $table            = 'email_events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'email_send_id', 'contact_id', 'event_type', 'event_source',
        'detected_at', 'raw_data', 'notes',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
