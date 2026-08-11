<?php

namespace App\Models;

use CodeIgniter\Model;

class CampaignModel extends Model
{
    protected $table            = 'campaigns';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;

    protected $allowedFields = [
        'name', 'description', 'subject_template', 'body_template',
        'gmail_account_id', 'status', 'requires_consent',
        'send_rate_per_hour', 'scheduled_at', 'started_at',
        'completed_at', 'created_by',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'name'             => 'required|max_length[150]',
        'subject_template' => 'required|max_length[255]',
        'body_template'    => 'required',
        'status'           => 'permit_empty|in_list[draft,scheduled,sending,paused,completed,cancelled]',
    ];
}
