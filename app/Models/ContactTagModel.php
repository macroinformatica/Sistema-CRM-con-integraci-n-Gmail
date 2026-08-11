<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactTagModel extends Model
{
    protected $table            = 'contact_tags';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['contact_id', 'tag_id'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
