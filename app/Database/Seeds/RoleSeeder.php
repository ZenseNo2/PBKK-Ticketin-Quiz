<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Data wajib (juga untuk production). */
class RoleSeeder extends Seeder
{
    public function run()
    {
        foreach ([
            'admin'     => 'Akses penuh',
            'organizer' => 'Mengelola acara miliknya',
            'officer'   => 'Memindai tiket acara yang ditugaskan',
            'customer'  => 'Mencari acara dan memesan tiket',
        ] as $name => $desc) {
            $this->db->table('roles')->ignore(true)->insert(['role_name' => $name, 'description' => $desc]);
        }
    }
}
