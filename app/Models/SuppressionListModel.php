<?php

namespace App\Models;

use CodeIgniter\Model;

class SuppressionListModel extends Model
{
    protected $table            = 'suppression_list';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'email', 'reason', 'notes', 'contact_id', 'added_by', 'source',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    protected $beforeInsert = ['normalizeEmail'];

    protected function normalizeEmail(array $data): array
    {
        if (isset($data['data']['email'])) {
            $data['data']['email'] = strtolower(trim($data['data']['email']));
        }

        return $data;
    }

    /**
     * Punto unico de verdad para saber si un email NO debe recibir
     * correos. El motor de envio debe llamar a este metodo (o a una
     * consulta equivalente) antes de cada envio individual.
     */
    public function isSuppressed(string $email): bool
    {
        return (bool) $this->where('email', strtolower(trim($email)))->first();
    }
}
