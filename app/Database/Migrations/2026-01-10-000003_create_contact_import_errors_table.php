<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Guarda el detalle de cada fila del Excel/CSV que no se pudo importar,
 * para que el usuario pueda revisar y corregir el archivo original.
 */
class CreateContactImportErrorsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'auto_increment' => true],
            'batch_id'       => ['type' => 'INT'],
            'row_number'     => ['type' => 'INT'],
            'raw_data'       => ['type' => 'JSON', 'null' => true],
            'error_type'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'error_message'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('batch_id');
        $this->forge->addForeignKey('batch_id', 'contact_import_batches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('contact_import_errors');

        $this->db->query(
            "ALTER TABLE contact_import_errors ADD CONSTRAINT chk_import_error_type
             CHECK (error_type IN ('invalid_email','missing_required_field','duplicate_in_file','duplicate_in_db','invalid_format','other'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('contact_import_errors');
    }
}
