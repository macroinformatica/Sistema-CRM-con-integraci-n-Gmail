<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registra cada proceso de importacion de Excel/CSV.
 * Permite auditar cuantas filas se importaron, cuantas fallaron
 * y cuantas eran duplicadas, sin mezclar esa informacion con la
 * tabla de contactos.
 */
class CreateContactImportBatchesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'auto_increment' => true],
            'original_filename'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_path'        => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'imported_by'        => ['type' => 'INT', 'null' => true],
            'total_rows'         => ['type' => 'INT', 'default' => 0],
            'valid_rows'         => ['type' => 'INT', 'default' => 0],
            'invalid_rows'       => ['type' => 'INT', 'default' => 0],
            'duplicate_rows'     => ['type' => 'INT', 'default' => 0],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'error_summary'      => ['type' => 'TEXT', 'null' => true],
            'started_at'         => ['type' => 'DATETIME', 'null' => true],
            'finished_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('imported_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('contact_import_batches');

        $this->db->query(
            "ALTER TABLE contact_import_batches ADD CONSTRAINT chk_import_batch_status
             CHECK (status IN ('pending','processing','completed','completed_with_errors','failed'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('contact_import_batches');
    }
}
