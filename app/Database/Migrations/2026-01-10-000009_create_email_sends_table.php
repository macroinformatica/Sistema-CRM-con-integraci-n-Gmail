<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registro de cada intento de envio real via Gmail API (requisito #10).
 * gmail_message_id / gmail_thread_id son los identificadores que
 * devuelve la Gmail API al enviar (messages.send) y se usan despues
 * para: (a) hacer polling de la conversacion y detectar respuestas, y
 * (b) evitar reenvios duplicados.
 */
class CreateEmailSendsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'auto_increment' => true],
            'campaign_contact_id'  => ['type' => 'INT'],
            'gmail_account_id'     => ['type' => 'INT', 'null' => true],
            'gmail_message_id'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'gmail_thread_id'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 20],
            'error_code'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'error_message'        => ['type' => 'TEXT', 'null' => true],
            'attempt_number'       => ['type' => 'INT', 'default' => 1],
            'sent_at'              => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('gmail_thread_id');
        $this->forge->addForeignKey('campaign_contact_id', 'campaign_contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('gmail_account_id', 'gmail_accounts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('email_sends');

        $this->db->query(
            "ALTER TABLE email_sends ADD CONSTRAINT chk_email_send_status
             CHECK (status IN ('queued','sent','failed'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('email_sends');
    }
}
