<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventsAndTickets extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'icon'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'calendar-event'],
            'color'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'blue'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->createTable('event_categories');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'organizer_id' => ['type' => 'INT', 'unsigned' => true],
            'category_id'  => ['type' => 'INT', 'unsigned' => true],
            'event_name'   => ['type' => 'VARCHAR', 'constraint' => 160],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 190],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'poster'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'event_date'   => ['type' => 'DATE'],
            'start_time'   => ['type' => 'TIME'],
            'end_time'     => ['type' => 'TIME'],
            'venue'        => ['type' => 'VARCHAR', 'constraint' => 160],
            'address'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('slug')->addKey(['status', 'event_date'])
            ->addForeignKey('organizer_id', 'users', 'id', '', 'RESTRICT')
            ->addForeignKey('category_id', 'event_categories', 'id', '', 'RESTRICT')
            ->createTable('events');

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id'      => ['type' => 'INT', 'unsigned' => true],
            'ticket_name'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'reserved_qty'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sold_qty'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'max_per_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 5],
            'sale_start'    => ['type' => 'DATETIME'],
            'sale_end'      => ['type' => 'DATETIME'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addKey('event_id')
            ->addForeignKey('event_id', 'events', 'id', '', 'RESTRICT')
            ->createTable('ticket_categories');

        // Pengaman terakhir di level database: stok tidak pernah bisa melebihi kuota.
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('ticket_categories')
            . ' ADD CONSTRAINT chk_stock CHECK (reserved_qty + sold_qty <= quota)');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id'    => ['type' => 'INT', 'unsigned' => true],
            'officer_id'  => ['type' => 'INT', 'unsigned' => true],
            'assigned_at' => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey(['event_id', 'officer_id'])
            ->addForeignKey('event_id', 'events', 'id', '', 'CASCADE')
            ->addForeignKey('officer_id', 'users', 'id', '', 'CASCADE')
            ->createTable('event_officers');
    }

    public function down()
    {
        foreach (['event_officers', 'ticket_categories', 'events', 'event_categories'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
