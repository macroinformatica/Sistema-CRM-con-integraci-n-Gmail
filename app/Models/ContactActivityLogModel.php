<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactActivityLogModel extends Model
{
    protected $table            = 'contact_activity_log';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'contact_id', 'event_type', 'description', 'related_campaign_id',
        'related_email_send_id', 'performed_by', 'metadata',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Helper para que el resto del sistema (importacion, campanas,
     * motor de envio) registre eventos de forma consistente sin
     * repetir el array cada vez.
     */
    public function log(int $contactId, string $eventType, ?string $description = null, array $extra = []): void
    {
        $this->insert(array_merge([
            'contact_id'  => $contactId,
            'event_type'  => $eventType,
            'description' => $description,
        ], $extra));
    }
}
