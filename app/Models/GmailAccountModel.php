<?php

namespace App\Models;

use CodeIgniter\Model;

class GmailAccountModel extends Model
{
    protected $table            = 'gmail_accounts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // Los tokens NUNCA se exponen a las vistas / JSON de la API por
    // accidente: se excluyen explicitamente al listar cuentas salvo
    // que el codigo los pida con select() explicito.
    protected $allowedFields = [
        'user_id', 'email_address', 'display_name', 'google_account_id',
        'oauth_access_token_encrypted', 'oauth_refresh_token_encrypted',
        'token_expires_at', 'granted_scopes', 'status', 'last_error',
        'daily_send_quota', 'sends_today', 'quota_reset_at', 'connected_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function safeList(?int $userId = null)
    {
        $builder = $this->select('id, user_id, email_address, display_name, status, daily_send_quota, sends_today, connected_at');
        if ($userId !== null) {
            $builder->where('user_id', $userId);
        }
        return $builder->findAll();
    }
}
