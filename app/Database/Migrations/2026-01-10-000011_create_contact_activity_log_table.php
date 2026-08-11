<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Historial completo de cada contacto (requisito #14): una linea de
 * tiempo con todo lo que le paso a un contacto (creado, importado,
 * consentimiento otorgado/revocado, agregado a campana, email enviado,
 * rebotado, respondido, suprimido, fusionado, nota manual, etc).
 * performed_by = null significa que lo hizo el sistema (ej. un job
 * automatico), no un usuario humano.
 */
class CreateContactActivityLogTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'auto_increment' => true],
            'contact_id'             => ['type' => 'INT'],
            'event_type'             => ['type' => 'VARCHAR', 'constraint' => 50],
            'description'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'related_campaign_id'    => ['type' => 'INT', 'null' => true],
            'related_email_send_id'  => ['type' => 'INT', 'null' => true],
            'performed_by'           => ['type' => 'INT', 'null' => true],
            'metadata'               => ['type' => 'JSON', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('contact_id');
        $this->forge->addKey('event_type');
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('related_campaign_id', 'campaigns', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('related_email_send_id', 'email_sends', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('performed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('contact_activity_log');
    }

    public function down()
    {
        $this->forge->dropTable('contact_activity_log');
    }
}
