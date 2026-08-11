<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabla nucleo del CRM. PostgreSQL es la unica fuente de verdad de los
 * contactos (requisito #16): Gmail nunca se usa como base de datos
 * principal, solo como canal de envio.
 *
 * Incluye:
 *  - normalizacion basica (email siempre en minusculas / trim antes de insertar)
 *  - validacion estructural del email (email_valid)
 *  - estado de consentimiento explicito (requisito #5)
 *  - hash de deduplicacion para deteccion rapida de duplicados (requisito #3)
 *  - soft delete (deleted_at) para no perder historial
 */
class CreateContactsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'auto_increment' => true],
            'import_batch_id'     => ['type' => 'INT', 'null' => true],
            'first_name'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 255],
            'email_valid'         => ['type' => 'BOOLEAN', 'default' => false],
            'phone'               => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'company'             => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'job_title'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'country'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'language'            => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'es'],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'consent_status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unknown'],
            'consent_source'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'consent_date'        => ['type' => 'DATETIME', 'null' => true],
            'consent_ip'          => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'dedupe_hash'         => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'custom_fields'       => ['type' => 'JSON', 'null' => true],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'last_engagement_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('dedupe_hash');
        $this->forge->addKey('status');
        $this->forge->addKey('consent_status');
        $this->forge->addForeignKey('import_batch_id', 'contact_import_batches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('contacts');

        $this->db->query(
            "ALTER TABLE contacts ADD CONSTRAINT chk_contact_status
             CHECK (status IN ('active','unsubscribed','bounced','invalid','suppressed'))"
        );
        $this->db->query(
            "ALTER TABLE contacts ADD CONSTRAINT chk_contact_consent_status
             CHECK (consent_status IN ('unknown','granted','revoked','not_required'))"
        );
        // Nota: el email se normaliza (trim + minusculas) en ContactModel
        // antes de cada insert/update, para que el UNIQUE de esta columna
        // funcione de forma consistente sin depender de extensiones extra.
    }

    public function down()
    {
        $this->forge->dropTable('contacts');
    }
}
