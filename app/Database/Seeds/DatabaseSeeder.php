<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data demo. Jalankan: php spark migrate:refresh && php spark db:seed DatabaseSeeder
 * Semua akun demo memakai kata sandi pada konstanta DEMO_PASSWORD. Jangan dipakai di production.
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo12345';

    private array $users = [];

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('Seeder demo tidak boleh dijalankan di production.');
        }
        helper('tiketin');
        mt_srand(2026);
        service('settings')->set('send_email', '0');
        $this->call(RoleSeeder::class);
        $this->seedUsers();
        $this->seedCategories();
        $events = $this->seedEvents();
        $this->seedBookings($events);
        service('settings')->set('send_email', '1');
    }

    private function seedUsers(): void
    {
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');
        $hash  = password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT);
        $list  = [
            ['admin', 'Super Admin', 'admin@tiketin.test', '081200000001'],
            ['organizer', 'Nusantara Live', 'organizer@tiketin.test', '081200000002'],
            ['organizer', 'Ruang Belajar ID', 'organizer2@tiketin.test', '081200000003'],
            ['officer', 'Dimas Pratama', 'officer@tiketin.test', '081200000004'],
            ['officer', 'Sari Wulandari', 'officer2@tiketin.test', '081200000005'],
            ['customer', 'Rania Putri', 'customer@tiketin.test', '081200000006'],
        ];

        foreach (['Bagas Wicaksono', 'Citra Lestari', 'Dewi Anggraini', 'Eko Saputra', 'Fitri Handayani', 'Galih Ramadhan', 'Hana Maharani', 'Intan Permata', 'Joko Santoso', 'Kirana Ayu'] as $i => $n) {
            $list[] = ['customer', $n, strtolower(strtok($n, ' ')) . '@contoh.test', '08130000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT)];
        }

        foreach ($list as $i => [$role, $name, $email, $phone]) {
            $this->db->table('users')->insert([
                'role_id' => $roles[$role], 'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $hash,
                'status' => $email === 'joko@contoh.test' ? 'inactive' : 'active',
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (40 - $i) . ' days')), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->users[$email] = ['id' => $this->db->insertID(), 'name' => $name, 'email' => $email, 'phone' => $phone, 'role_name' => $role];
        }
    }

    private function seedCategories(): void
    {
        foreach ([
            ['Seminar & Workshop', 'Belajar langsung dari praktisi', 'mortarboard', 'blue'],
            ['Konser & Pertunjukan', 'Musik dan panggung', 'music-note-beamed', 'purple'],
            ['Pendidikan', 'Lomba, kelas, dan bootcamp', 'book', 'green'],
            ['Festival & Pameran', 'Seni, kuliner, budaya', 'stars', 'orange'],
            ['Komunitas', 'Kumpul bareng sehobi', 'people', 'pink'],
        ] as [$n, $d, $i, $c]) {
            $this->db->table('event_categories')->insert(['category_name' => $n, 'description' => $d, 'icon' => $i, 'color' => $c, 'created_at' => date('Y-m-d H:i:s')]);
        }
    }

    private function seedEvents(): array
    {
        $cat  = array_column($this->db->table('event_categories')->get()->getResultArray(), 'id', 'category_name');
        $live = $this->users['organizer@tiketin.test']['id'];
        $edu  = $this->users['organizer2@tiketin.test']['id'];
        // poster, organizer, kategori, nama, hari dari sekarang, mulai, selesai, lokasi, alamat, status, deskripsi, tiket[nama, harga, kuota, maks]
        $rows = [
            ['bootcamp', $edu, 'Pendidikan', 'Bootcamp Web CodeIgniter 4', 0, '08:00', '23:30', 'Gedung Riset Digital', 'Jl. Teknik Kimia, Keputih, Surabaya', 'published', "Satu hari penuh membangun aplikasi web dari nol: routing, model, view, sampai deployment.\n\nPeserta membawa laptop sendiri. Materi, makan siang, dan sertifikat sudah termasuk.", [['Regular', 150000, 60, 4], ['VIP + Mentoring', 350000, 15, 2]]],
            ['fotografi', $live, 'Komunitas', 'Meetup Fotografi Jalanan', 4, '15:30', '18:30', 'Kota Lama Surabaya', 'Jl. Rajawali, Krembangan, Surabaya', 'published', "Jalan santai memotret sudut Kota Lama saat cahaya sore. Semua kamera boleh, termasuk ponsel.\n\nDitutup dengan sesi bedah foto bersama.", [['Peserta', 0, 40, 2]]],
            ['ai-umkm', $edu, 'Seminar & Workshop', 'Seminar AI untuk UMKM', 8, '09:00', '12:00', 'Hotel Majapahit', 'Jl. Tunjungan No. 65, Surabaya', 'published', "Cara praktis memakai AI untuk foto produk, balas pelanggan, dan catatan keuangan usaha kecil.\n\nContoh nyata dari pelaku UMKM, tanpa istilah rumit.", [['Early Bird', 75000, 50, 4], ['Regular', 100000, 120, 5]]],
            ['uiux', $edu, 'Seminar & Workshop', 'Workshop UI/UX untuk Pemula', 10, '13:00', '17:00', 'Koridor Coworking', 'Jl. Tunjungan No. 1-3, Surabaya', 'published', "Dari sketsa kertas sampai prototipe yang bisa diklik. Cocok untuk yang belum pernah mendesain.", [['Regular', 125000, 40, 3]]],
            ['lari', $live, 'Komunitas', 'Surabaya Sunrise Run 10K', 11, '05:00', '09:00', 'Balai Pemuda', 'Jl. Gubernur Suryo No. 15, Surabaya', 'published', "Lari pagi melewati ikon kota. Termasuk jersey, medali, dan air minum di tiga titik.", [['5K', 120000, 300, 5], ['10K', 175000, 250, 5]]],
            ['senja', $live, 'Konser & Pertunjukan', 'Senja Akustik Fest', 17, '16:00', '22:00', 'Taman Bungkul', 'Jl. Taman Bungkul, Darmo, Surabaya', 'published', "Sore sampai malam ditemani musik akustik dari musisi lokal. Bawa tikar, duduk di rumput, nikmati senja.\n\nArea makanan dan ruang ramah anak tersedia.", [['Early Bird', 95000, 100, 4], ['Regular', 150000, 400, 5], ['VIP', 250000, 60, 4]]],
            ['kuliner', $live, 'Festival & Pameran', 'Festival Kuliner Nusantara', 24, '10:00', '21:00', 'Grand City Convex', 'Jl. Walikota Mustajab No. 1, Surabaya', 'published', "Lebih dari 80 gerai makanan dari Sabang sampai Merauke, demo masak, dan lomba makan pedas.", [['Harian', 35000, 800, 10], ['Keluarga (4 orang)', 110000, 150, 3]]],
            ['garis', $live, 'Festival & Pameran', 'Pameran Seni Garis Waktu', 37, '10:00', '20:00', 'Galeri Dewan Kesenian', 'Jl. Gubernur Suryo, Surabaya', 'published', "Tiga puluh perupa muda membaca ulang sejarah kota lewat lukisan, instalasi, dan cahaya.", [['Umum', 50000, 300, 6], ['Pelajar', 25000, 200, 6]]],
            ['jazz', $live, 'Konser & Pertunjukan', 'Nusantara Jazz Night', 45, '19:00', '23:00', 'Ciputra Hall', 'Jl. Mayjen HR Muhammad, Surabaya', 'published', "Malam jazz dengan sentuhan gamelan dan angklung. Tempat duduk bernomor bebas per zona.", [['Silver', 200000, 250, 6], ['Gold', 350000, 120, 4], ['Platinum', 600000, 30, 2]]],
            ['sains', $edu, 'Pendidikan', 'Olimpiade Sains Terbuka', 52, '08:00', '15:00', 'Graha Sepuluh Nopember', 'Kampus ITS Sukolilo, Surabaya', 'published', "Lomba sains untuk siswa SMP dan SMA. Hadiah beasiswa dan medali untuk sepuluh besar.", [['Peserta SMP', 60000, 200, 10], ['Peserta SMA', 60000, 200, 10]]],
            ['teater', $live, 'Konser & Pertunjukan', 'Teater Rumah Kaca', 60, '19:30', '21:30', 'Gedung Cak Durasim', 'Jl. Genteng Kali No. 85, Surabaya', 'pending_review', "Drama dua babak tentang keluarga yang menyimpan satu rahasia besar.", [['Regular', 85000, 180, 5]]],
            [null, $edu, 'Seminar & Workshop', 'Kelas Menulis Cerita Pendek', 70, '09:00', '12:00', 'Perpustakaan Kota', 'Jl. Rungkut Asri Tengah, Surabaya', 'draft', "Latihan menulis cerpen dengan umpan balik langsung.", []],
        ];
        $out = [];

        foreach ($rows as $r) {
            [$poster, $org, $c, $name, $days, $start, $end, $venue, $addr, $status, $desc, $tickets] = $r;
            $file = null;
            $src  = __DIR__ . '/posters/' . $poster . '.jpg';
            if ($poster && is_file($src)) {
                $file = bin2hex(random_bytes(16)) . '.jpg';
                if (ENVIRONMENT !== 'testing') {
                    copy($src, FCPATH . 'uploads/posters/' . $file);
                }
            }
            $date = date('Y-m-d', strtotime("+$days days"));
            $this->db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $cat[$c], 'event_name' => $name, 'slug' => url_title($name, '-', true), 'description' => $desc, 'poster' => $file,
                'event_date' => $date, 'start_time' => $start, 'end_time' => $end, 'venue' => $venue, 'address' => $addr, 'status' => $status,
                'created_at' => date('Y-m-d H:i:s', strtotime('-20 days')), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $event = ['id' => $this->db->insertID(), 'event_name' => $name, 'event_date' => $date, 'end_time' => $end . ':00', 'status' => $status, 'tickets' => []];

            foreach ($tickets as [$tn, $price, $quota, $max]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $event['id'], 'ticket_name' => $tn, 'price' => $price, 'quota' => $quota, 'max_per_order' => $max,
                    'sale_start' => date('Y-m-d 00:00:00', strtotime('-20 days')), 'sale_end' => $date . ' ' . $end . ':00', 'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $event['tickets'][] = ['id' => $this->db->insertID(), 'max' => $max, 'quota' => $quota];
            }
            $out[] = $event;
        }
        $o1 = $this->users['officer@tiketin.test']['id'];
        $o2 = $this->users['officer2@tiketin.test']['id'];

        foreach ([[0, $o1], [1, $o1], [5, $o1], [2, $o2], [4, $o2]] as [$i, $o]) {
            $this->db->table('event_officers')->insert(['event_id' => $out[$i]['id'], 'officer_id' => $o, 'assigned_at' => date('Y-m-d H:i:s')]);
        }

        return $out;
    }

    /** Transaksi dibuat lewat service sungguhan agar stok, pembayaran, dan tiket konsisten; lalu tanggalnya dimundurkan. */
    private function seedBookings(array $events): void
    {
        $customers = array_values(array_filter($this->users, static fn ($u) => $u['role_name'] === 'customer' && ! in_array($u['email'], ['customer@tiketin.test', 'joko@contoh.test'], true)));
        $friends   = ['Adit', 'Bunga', 'Cahya', 'Damar', 'Elang', 'Farah', 'Gita', 'Hilmi', 'Indah', 'Juna'];
        $methods   = ['qris', 'va_bca', 'va_mandiri', 'ewallet'];
        $published = array_values(array_filter($events, static fn ($e) => $e['status'] === 'published'));
        $weights   = [0, 0, 0, 1, 2, 2, 3, 4, 4, 5, 5, 5, 5, 6, 6, 7, 8, 8, 9];

        for ($i = 0; $i < 110; $i++) {
            $user  = $customers[mt_rand(0, count($customers) - 1)];
            $event = $published[$weights[mt_rand(0, count($weights) - 1)]];
            $tk    = $event['tickets'][mt_rand(0, count($event['tickets']) - 1)];
            $qty   = mt_rand(1, min(3, $tk['max']));
            $names = [['name' => $user['name'], 'email' => $user['email']]];
            for ($k = 1; $k < $qty; $k++) {
                $names[] = ['name' => $friends[mt_rand(0, 9)] . ' ' . explode(' ', $user['name'])[1], 'email' => ''];
            }

            try {
                $b = $this->book($user, $event, $tk['id'], $names);
            } catch (\App\Services\DomainException) {
                continue; // stok kategori ini sudah habis
            }
            $ago  = (int) floor(13 * (1 - sqrt(mt_rand(0, 1000) / 1000))); // makin baru makin ramai
            $when = date('Y-m-d H:i:s', min(time() - 600, strtotime("-$ago days") - mt_rand(0, 20000)));
            $roll = mt_rand(1, 100);
            if ($roll <= 8) {
                $this->db->table('bookings')->where('id', $b['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 5)]);
                service('booking')->expireOverdue();
            } elseif ($roll <= 12) {
                service('booking')->cancel($b);
            } else {
                $p = $this->payOnline($b, $methods[mt_rand(0, 3)]);
                if ($roll <= 15) {
                    service('payment')->refund($b, $this->users['admin@tiketin.test']['id']);
                }
                $this->db->table('payments')->where('id', $p['id'])->update(['created_at' => $when, 'paid_at' => date('Y-m-d H:i:s', strtotime($when) + 240)]);
            }
            $this->backdate($b['id'], $when);
        }

        // Cerita akun demo Rania: tiket siap pakai, pesanan menunggu bayar, dan riwayat lain.
        $rania = $this->users['customer@tiketin.test'];
        $me    = ['name' => $rania['name'], 'email' => $rania['email']];
        foreach ([[0, 0, [$me]], [5, 2, [$me, ['name' => 'Bima Aditya', 'email' => 'bima@contoh.test']]], [8, 1, [$me]], [1, 0, [$me]]] as [$e, $t, $names]) {
            $b = $this->book($rania, $published[$e], $published[$e]['tickets'][$t]['id'], $names);
            (float) $b['total_amount'] > 0 ? $this->payOnline($b, 'qris') : service('payment')->create($b, 'free');
            $this->backdate($b['id'], date('Y-m-d H:i:s', strtotime('-' . ($e + 1) . ' days')));
        }
        $b = $this->book($rania, $published[6], $published[6]['tickets'][0]['id'], [$me]);
        service('booking')->cancel($b);

        // Transfer manual yang menunggu verifikasi.
        foreach ([[$customers[0], 5, 1], [$customers[3], 8, 0]] as [$u, $e, $t]) {
            $b     = $this->book($u, $published[$e], $published[$e]['tickets'][$t]['id'], [['name' => $u['name'], 'email' => $u['email']], ['name' => 'Adit Nugroho', 'email' => '']]);
            $p     = service('payment')->create($b, 'manual_transfer');
            $proof = bin2hex(random_bytes(16)) . '.jpg';
            if (is_file(__DIR__ . '/posters/bukti.jpg') && ENVIRONMENT !== 'testing') {
                copy(__DIR__ . '/posters/bukti.jpg', WRITEPATH . 'proofs/' . $proof);
            }
            service('payment')->attachProof($p, $proof);
        }

        // Kehadiran event hari ini: sebagian peserta (selain Rania) sudah check-in, plus satu penolakan.
        $officer = $this->users['officer@tiketin.test'];
        $tickets = service('tickets')->query()->where('b.event_id', $published[0]['id'])->where('t.status', 'Valid')->where('b.user_id !=', $rania['id'])->get()->getResultArray();

        foreach (array_slice($tickets, 0, (int) ceil(count($tickets) * 0.55)) as $k => $t) {
            service('tickets')->checkIn($t['qr_token'], (int) $published[0]['id'], $officer);
            if ($k === 3) {
                service('tickets')->checkIn($t['qr_token'], (int) $published[0]['id'], $officer);
            }
        }
    }

    private function book(array $user, array $event, int $ticketId, array $names): array
    {
        return service('booking')->create($user, $event, [$ticketId => count($names)], [$ticketId => $names], ['name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone']]);
    }

    /** Lunasi lewat jalur webhook yang sama dengan gateway. */
    private function payOnline(array $b, string $method): array
    {
        $p = service('payment')->create($b, (float) $b['total_amount'] > 0 ? $method : 'free');
        if ($p['payment_method'] !== 'free') {
            $call = service('payment')->gateway()->simulate($p, 'success');
            service('payment')->handleWebhook($call['body'], $call['signature']);
        }

        return $p;
    }

    private function backdate(int $id, string $when): void
    {
        $this->db->table('bookings')->where('id', $id)->update(['booking_date' => $when, 'created_at' => $when]);
        $this->db->query('UPDATE e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id SET t.issued_at = ? WHERE bi.booking_id = ?', [$when, $id]);
    }
}
