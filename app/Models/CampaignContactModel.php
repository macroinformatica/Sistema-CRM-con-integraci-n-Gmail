<?php

namespace App\Models;

use CodeIgniter\Model;

class CampaignContactModel extends Model
{
    protected $table            = 'campaign_contacts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'campaign_id', 'contact_id', 'status', 'personalized_subject',
        'personalized_body', 'skip_reason', 'added_at', 'processed_at',
    ];

    protected $useTimestamps = false;
}
