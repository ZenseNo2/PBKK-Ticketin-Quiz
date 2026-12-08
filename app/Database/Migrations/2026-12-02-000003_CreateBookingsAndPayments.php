<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookingsAndPayments extends Migration
{
    public function up()
    {
        $money = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0];

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'user_id'      => ['type' => 'INT', 'unsigned' => true],
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'buyer_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'buyer_email'  => ['type' => 'VARCHAR', 'constraint' => 190],
            'buyer_phone'  => ['type' => 'VARCHAR', 'constraint' => 25],
            'booking_date' => ['type' => 'DATETIME'],
            'subtotal'     => $money,
            'admin_fee'    => $money,
            'discount'     => $money,
            'total_amount' => $money,
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'expired_at'   => ['type' => 'DATETIME'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('booking_code')->addKey(['status', 'expired_at'])
            ->addKey('event_id')->addKey('user_id')
            ->addForeignKey('user_id', 'users', 'id', '', 'RESTRICT')
            ->addForeignKey('event_id', 'events', 'id', '', 'RESTRICT')
            ->createTable('bookings');

        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'unsigned' => true],
            'quantity'           => ['type' => 'INT', 'unsigned' => true],
            'unit_price'         => $money,
            'subtotal'           => $money,
            'attendees'          => ['type' => 'TEXT', 'null' => true],
        ])->addPrimaryKey('id')
            ->addForeignKey('booking_id', 'bookings', 'id', '', 'CASCADE')
            ->addForeignKey('ticket_category_id', 'ticket_categories', 'id', '', 'RESTRICT')
            ->createTable('booking_items');

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'        => ['type' => 'INT', 'unsigned' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'pay_code'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'amount'            => $money,
            'payment_status'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'proof_file'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'note'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verified_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('payment_reference')->addKey('payment_status')
            ->addForeignKey('booking_id', 'bookings', 'id', '', 'CASCADE')
            ->addForeignKey('verified_by', 'users', 'id', '', 'SET NULL')
            ->createTable('payments');

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'payment_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'payload'          => ['type' => 'TEXT', 'null' => true],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'processed_at'     => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('gateway_event_id')
            ->addForeignKey('payment_id', 'payments', 'id', '', 'CASCADE')
            ->createTable('payment_logs');
    }

    public function down()
    {
        foreach (['payment_logs', 'payments', 'booking_items', 'bookings'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
