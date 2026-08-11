<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cola de revision de posibles duplicados detectados entre contactos
 * (por email exacto, telefono, o coincidencia nombre+empresa). No se
 * fusionan automaticamente: un usuario revisa y decide (merge/ignore),
 * para evitar perder datos por error.
 */
class CreateContactDuplicatesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'auto_increment' => true],
            'contact_id'              => ['type' => 'INT'],
            'duplicate_of_contact_id' => ['type' => 'INT'],
            'match_type'              => ['type' => 'VARCHAR', 'constraint' => 30],
            'confidence_score'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'status'                  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'reviewed_by'             => ['type' => 'INT', 'null' => true],
            'reviewed_at'             => ['type' => 'DATETIME', 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('duplicate_of_contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('reviewed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('contact_duplicates');

        $this->db->query(
            "ALTER TABLE contact_duplicates ADD CONSTRAINT chk_dup_match_type
             CHECK (match_type IN ('email_exact','phone_exact','name_company_fuzzy'))"
        );
        $this->db->query(
            "ALTER TABLE contact_duplicates ADD CONSTRAINT chk_dup_status
             CHECK (status IN ('pending','merged','ignored'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('contact_duplicates');
    }
}
