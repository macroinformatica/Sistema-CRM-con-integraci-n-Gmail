<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Asocia contactos a una campana (requisito #7) y guarda el estado
 * individual de cada destinatario dentro de esa campana. Un mismo
 * contacto puede estar "skipped_suppressed" o "skipped_no_consent" en
 * lugar de enviarsele, lo cual queda registrado explicitamente en vez
 * de simplemente omitirse en silencio.
 */
class CreateCampaignContactsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'auto_increment' => true],
            'campaign_id'           => ['type' => 'INT'],
            'contact_id'            => ['type' => 'INT'],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'personalized_subject'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'personalized_body'     => ['type' => 'TEXT', 'null' => true],
            'skip_reason'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'added_at'              => ['type' => 'DATETIME', 'null' => true],
            'processed_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addUniqueKey(['campaign_id', 'contact_id']);
        $this->forge->addForeignKey('campaign_id', 'campaigns', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('campaign_contacts');

        $this->db->query(
            "ALTER TABLE campaign_contacts ADD CONSTRAINT chk_campaign_contact_status
             CHECK (status IN ('pending','queued','sent','failed','skipped_suppressed',
                                'skipped_no_consent','skipped_invalid_email','bounced',
                                'replied','unsubscribed'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('campaign_contacts');
    }
}
