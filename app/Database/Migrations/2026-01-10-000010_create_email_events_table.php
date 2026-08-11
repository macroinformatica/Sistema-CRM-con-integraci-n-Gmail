<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Eventos detectados sobre un envio: rebotes, respuestas, quejas,
 * clicks en "unsubscribe" (requisitos #11 y #12). raw_data guarda el
 * payload original (ej. el mensaje de rebote de Gmail) para poder
 * auditar como se detecto el evento.
 */
class CreateEmailEventsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'auto_increment' => true],
            'email_send_id'  => ['type' => 'INT', 'null' => true],
            'contact_id'     => ['type' => 'INT'],
            'event_type'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'event_source'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'detected_at'    => ['type' => 'DATETIME', 'null' => true],
            'raw_data'       => ['type' => 'JSON', 'null' => true],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('event_type');
        $this->forge->addForeignKey('email_send_id', 'email_sends', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('contact_id', 'contacts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('email_events');

        $this->db->query(
            "ALTER TABLE email_events ADD CONSTRAINT chk_email_event_type
             CHECK (event_type IN ('bounce_hard','bounce_soft','reply','complaint','unsubscribe_click','out_of_office'))"
        );
        $this->db->query(
            "ALTER TABLE email_events ADD CONSTRAINT chk_email_event_source
             CHECK (event_source IN ('gmail_api_poll','gmail_watch_push','manual_review'))"
        );
    }

    public function down()
    {
        $this->forge->dropTable('email_events');
    }
}
