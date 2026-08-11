<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailSendModel extends Model
{
    protected $table            = 'email_sends';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'campaign_contact_id', 'gmail_account_id', 'gmail_message_id',
        'gmail_thread_id', 'status', 'error_code', 'error_message',
        'attempt_number', 'sent_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
