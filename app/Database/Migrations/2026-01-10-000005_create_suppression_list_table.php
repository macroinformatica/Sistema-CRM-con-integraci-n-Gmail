<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Lista de supresion global: cualquier email aqui NUNCA debe recibir
 * envios de campana, sin importar en cuantas campanas o contactos
 * aparezca. Es intencionalmente independiente de "contacts.status"
 * para que sea imposible de saltarse por error desde otra ruta de
 * codigo (requisito #13). El motor de envio (capa 4) debe consultar
 * esta tabla antes de cada envio, ademas del estado del contacto.
 */
class CreateSuppressionListTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'auto_increment' => true],
            'email'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'reason'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'contact_id'  => ['type' => 'INT', 'null' => true],
            'added_by'    => ['type' => 'INT', 'null' => true],
            'source'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('added_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('suppression_list');

        $this->db->query(
            "ALTER TABLE suppression_list ADD CONSTRAINT chk_suppression_reason
             CHECK (reason IN ('unsubscribed','bounced_hard','bounced_soft_repeated','complaint','manual_legal','manual_other'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('suppression_list');
    }
}
