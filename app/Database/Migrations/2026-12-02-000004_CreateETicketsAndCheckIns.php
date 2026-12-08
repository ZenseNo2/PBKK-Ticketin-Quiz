<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateETicketsAndCheckIns extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_item_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'qr_token'        => ['type' => 'CHAR', 'constraint' => 64],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Valid'],
            'issued_at'       => ['type' => 'DATETIME'],
        ])->addPrimaryKey('id')->addUniqueKey('ticket_code')->addUniqueKey('qr_token')
            ->addForeignKey('booking_item_id', 'booking_items', 'id', '', 'RESTRICT')
            ->createTable('e_tickets');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id'  => ['type' => 'INT', 'unsigned' => true],
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'unsigned' => true],
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20],
            'note'         => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
        ])->addPrimaryKey('id')->addKey(['event_id', 'status'])
            ->addForeignKey('e_ticket_id', 'e_tickets', 'id', '', 'RESTRICT')
            ->addForeignKey('event_id', 'events', 'id', '', 'RESTRICT')
            ->addForeignKey('officer_id', 'users', 'id', '', 'RESTRICT')
            ->createTable('check_ins');
    }

    public function down()
    {
        $this->forge->dropTable('check_ins', true);
        $this->forge->dropTable('e_tickets', true);
    }
}
