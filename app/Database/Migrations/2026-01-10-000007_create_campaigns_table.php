<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Campanas de envio (requisito #6). send_rate_per_hour existe para que
 * el motor de envio (capa 4) reparta los envios en el tiempo y no
 * dispare todo de golpe, respetando limites de Gmail y buenas
 * practicas de entregabilidad.
 */
class CreateCampaignsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'auto_increment' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'       => ['type' => 'TEXT', 'null' => true],
            'subject_template'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'body_template'     => ['type' => 'TEXT'],
            'gmail_account_id'  => ['type' => 'INT', 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'requires_consent'  => ['type' => 'BOOLEAN', 'default' => true],
            'send_rate_per_hour'=> ['type' => 'INT', 'default' => 20],
            'scheduled_at'      => ['type' => 'DATETIME', 'null' => true],
            'started_at'        => ['type' => 'DATETIME', 'null' => true],
            'completed_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_by'        => ['type' => 'INT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('gmail_account_id', 'gmail_accounts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('campaigns');

        $this->db->query(
            "ALTER TABLE campaigns ADD CONSTRAINT chk_campaign_status
             CHECK (status IN ('draft','scheduled','sending','paused','completed','cancelled'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('campaigns');
    }
}
