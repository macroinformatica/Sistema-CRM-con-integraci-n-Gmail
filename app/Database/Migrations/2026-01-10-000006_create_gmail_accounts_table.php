<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cuentas Gmail conectadas via OAuth 2.0 (requisito #8).
 *
 * IMPORTANTE:
 *  - Aqui NUNCA se guarda una contrasena de Gmail. Solo se guardan
 *    tokens OAuth (access/refresh), y esos tokens se cifran a nivel de
 *    aplicacion (CodeIgniter Encryption service, con encryption.key)
 *    antes de insertarse: por eso las columnas terminan en "_encrypted"
 *    y son TEXT, no VARCHAR corto.
 *  - daily_send_quota / sends_today existen para que la propia app
 *    respete limites propios por debajo del limite de Google, nunca
 *    para evadirlos (requisito de no evasion de limites de Gmail).
 */
class CreateGmailAccountsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                            => ['type' => 'INT', 'auto_increment' => true],
            'user_id'                       => ['type' => 'INT'],
            'email_address'                 => ['type' => 'VARCHAR', 'constraint' => 255],
            'display_name'                  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'google_account_id'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'oauth_access_token_encrypted'  => ['type' => 'TEXT', 'null' => true],
            'oauth_refresh_token_encrypted' => ['type' => 'TEXT', 'null' => true],
            'token_expires_at'              => ['type' => 'DATETIME', 'null' => true],
            'granted_scopes'                => ['type' => 'TEXT', 'null' => true],
            'status'                        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'last_error'                    => ['type' => 'TEXT', 'null' => true],
            'daily_send_quota'              => ['type' => 'INT', 'default' => 100],
            'sends_today'                   => ['type' => 'INT', 'default' => 0],
            'quota_reset_at'                => ['type' => 'DATETIME', 'null' => true],
            'connected_at'                  => ['type' => 'DATETIME', 'null' => true],
            'created_at'                    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                    => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email_address');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('gmail_accounts');

        $this->db->query(
            "ALTER TABLE gmail_accounts ADD CONSTRAINT chk_gmail_account_status
             CHECK (status IN ('pending','active','revoked','error'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('gmail_accounts');
    }
}
