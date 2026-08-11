<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Etiquetas simples para segmentar contactos (ej. "cliente", "prospecto",
 * "evento_2026"). Utiles para filtrar a quien se asocia en una campana
 * sin depender solo de campos fijos.
 */
class CreateTagsTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'color'       => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('tags');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'auto_increment' => true],
            'contact_id'  => ['type' => 'INT'],
            'tag_id'      => ['type' => 'INT'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['contact_id', 'tag_id']);
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tag_id', 'tags', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('contact_tags');
    }

    public function down()
    {
        $this->forge->dropTable('contact_tags');
        $this->forge->dropTable('tags');
    }
}
