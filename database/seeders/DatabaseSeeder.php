<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Ensure default avatar directory and avatar asset exist
        $avatarDir = public_path('uploads/avatars');
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0755, true);
        }
        $seedAvatar = resource_path('seeds/avatar_user_ghozi_f1432b0ecd27.jpg');
        $targetAvatar = $avatarDir . '/avatar_user_ghozi_f1432b0ecd27.jpg';
        if (file_exists($seedAvatar) && !file_exists($targetAvatar)) {
            copy($seedAvatar, $targetAvatar);
            chmod($targetAvatar, 0644);
        }

        $hash = '$2y$12$P5EM.xbAuRQ5by6cF01YWeGIxcbw6PgBjSTv6/0movmFmTCPJSBmC'; // password123

        // 1. Houses
        DB::table('houses')->upsert([
            [
                'id' => 'house_utama',
                'name' => 'House Utama',
                'address' => 'Kantor LOGIKAin, Lengkong, Bojongsoang, Kabupaten Bandung, Jawa Barat 40287',
                'invite_code' => 'KTRK-2026',
                'currency' => 'IDR',
                'rules' => 'Jaga kebersihan bersama, matikan lampu saat tidak digunakan, bayar uang kas tepat waktu.',
                'created_at' => now(),
            ],
            [
                'id' => 'house_demo',
                'name' => 'Kontrakan Sleman Impian',
                'address' => 'Kantor LOGIKAin, Lengkong, Bojongsoang, Kabupaten Bandung, Jawa Barat 40287',
                'invite_code' => 'DEMO-2026',
                'currency' => 'IDR',
                'rules' => 'Jaga ketertiban kontrakan bersama.',
                'created_at' => now(),
            ],
        ], ['id']);

        // 2. Users
        $users = [
            [
                'id' => 1,
                'uid' => 'user_ghozi',
                'house_id' => 'house_utama',
                'name' => 'Sulthan Ali Ghozi',
                'username' => 'ghozi',
                'email' => 'ghozi@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'admin',
                'phone' => '081234567890',
                'qris_payload' => '00020101021126410015ID.CO.GOPAY.WWW011893600914382026012351440014ID.CO.QRIS.WWW0215ID10200000000010303UMI5204481453033605802ID5917Sulthan Ali Ghozi6006Sleman61055528163046C85',
                'avatar_url' => '/uploads/avatars/avatar_user_ghozi_f1432b0ecd27.jpg',
                'is_active' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 2,
                'uid' => 'user_budi',
                'house_id' => 'house_utama',
                'name' => 'Budi Santoso',
                'username' => 'budi',
                'email' => 'budi@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'member',
                'phone' => '081234567891',
                'qris_payload' => null,
                'avatar_url' => null,
                'is_active' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 3,
                'uid' => 'user_dimas',
                'house_id' => 'house_utama',
                'name' => 'Dimas Pratama',
                'username' => 'dimas',
                'email' => 'dimas@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'member',
                'phone' => '081234567892',
                'qris_payload' => null,
                'avatar_url' => null,
                'is_active' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 4,
                'uid' => 'user_rian',
                'house_id' => 'house_utama',
                'name' => 'Rian Ardiansyah',
                'username' => 'rian',
                'email' => 'rian@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'member',
                'phone' => '081234567893',
                'qris_payload' => null,
                'avatar_url' => null,
                'is_active' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 5,
                'uid' => 'user_fajar',
                'house_id' => 'house_utama',
                'name' => 'Fajar Nugraha',
                'username' => 'fajar',
                'email' => 'fajar@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'member',
                'phone' => '081234567894',
                'qris_payload' => null,
                'avatar_url' => null,
                'is_active' => 1,
                'created_at' => now(),
            ],
            [
                'id' => 6,
                'uid' => 'user_ilham',
                'house_id' => 'house_utama',
                'name' => 'Ilham Saputra',
                'username' => 'ilham',
                'email' => 'ilham@kontrakan.id',
                'password_hash' => $hash,
                'password' => $hash,
                'role' => 'member',
                'phone' => '081234567895',
                'qris_payload' => null,
                'avatar_url' => null,
                'is_active' => 1,
                'created_at' => now(),
            ],
        ];

        DB::table('users')->upsert($users, ['id']);

        // 3. Needs
        $needs = [
            [
                'id' => 'need_air_galon',
                'house_id' => 'house_utama',
                'name' => 'Air Galon',
                'icon' => 'droplet',
                'category' => 'Konsumsi',
                'color' => '#0284c7',
                'rotation_type' => 'individual',
                'rotation_participants' => json_encode(['user_ghozi', 'user_budi', 'user_dimas', 'user_rian', 'user_fajar', 'user_ilham']),
                'current_duty_member_ids' => json_encode(['user_ghozi']),
                'status' => 'AVAILABLE',
                'average_consumption_days' => 4,
                'unit' => 'galon',
                'notes' => 'Air mineral galon dispenser ruang tengah. Beli di depot isi ulang.',
                'last_purchaser_id' => 'user_ilham',
                'last_amount' => 20000,
                'last_purchased_at' => now()->subDays(2),
                'expected_depleted_at' => now()->addDays(2),
                'created_at' => now(),
            ],
            [
                'id' => 'need_minyak_goreng',
                'house_id' => 'house_utama',
                'name' => 'Minyak Goreng',
                'icon' => 'flame',
                'category' => 'Dapur',
                'color' => '#eab308',
                'rotation_type' => 'subgroup',
                'rotation_participants' => json_encode(['user_ghozi', 'user_budi', 'user_dimas', 'user_rian']),
                'current_duty_member_ids' => json_encode(['user_budi']),
                'status' => 'LOW',
                'average_consumption_days' => 14,
                'unit' => 'pouch 2L',
                'notes' => 'Khusus anggota yang aktif memasak di dapur bersama.',
                'last_purchaser_id' => 'user_ghozi',
                'last_amount' => 36000,
                'last_purchased_at' => now()->subDays(12),
                'expected_depleted_at' => now()->addDays(2),
                'created_at' => now(),
            ],
            [
                'id' => 'need_gas_lpg',
                'house_id' => 'house_utama',
                'name' => 'Gas LPG 3Kg',
                'icon' => 'cylinder',
                'category' => 'Dapur',
                'color' => '#ef4444',
                'rotation_type' => 'pair',
                'rotation_participants' => json_encode(['user_ghozi', 'user_dimas', 'user_budi', 'user_rian', 'user_fajar', 'user_ilham']),
                'current_duty_member_ids' => json_encode(['user_dimas', 'user_ghozi']),
                'status' => 'AVAILABLE',
                'average_consumption_days' => 21,
                'unit' => 'tabung',
                'notes' => 'Rotasi 2 orang per giliran untuk angkat tabung gas ke pangkalan.',
                'last_purchaser_id' => 'user_budi',
                'last_amount' => 22000,
                'last_purchased_at' => now()->subDays(10),
                'expected_depleted_at' => now()->addDays(11),
                'created_at' => now(),
            ],
            [
                'id' => 'need_listrik_token_1',
                'house_id' => 'house_utama',
                'name' => 'Listrik Token Lt. 1',
                'icon' => 'zap',
                'category' => 'Utilitas',
                'color' => '#10b981',
                'rotation_type' => 'token_group',
                'rotation_participants' => json_encode(['user_ghozi', 'user_budi', 'user_dimas']),
                'current_duty_member_ids' => json_encode(['user_dimas']),
                'status' => 'AVAILABLE',
                'average_consumption_days' => 15,
                'unit' => 'kwh',
                'notes' => 'Meteran Listrik Lt. 1. No. Meter: 32145678901',
                'last_purchaser_id' => 'user_budi',
                'last_amount' => 100000,
                'last_purchased_at' => now()->subDays(5),
                'expected_depleted_at' => now()->addDays(10),
                'created_at' => now(),
            ],
            [
                'id' => 'need_listrik_token_2',
                'house_id' => 'house_utama',
                'name' => 'Listrik Token Lt. 2',
                'icon' => 'zap',
                'category' => 'Utilitas',
                'color' => '#8b5cf6',
                'rotation_type' => 'token_group',
                'rotation_participants' => json_encode(['user_rian', 'user_fajar', 'user_ilham']),
                'current_duty_member_ids' => json_encode(['user_rian']),
                'status' => 'LOW',
                'average_consumption_days' => 15,
                'unit' => 'kwh',
                'notes' => 'Meteran Listrik Lt. 2. No. Meter: 32145678902',
                'last_purchaser_id' => 'user_ilham',
                'last_amount' => 100000,
                'last_purchased_at' => now()->subDays(14),
                'expected_depleted_at' => now()->addDay(),
                'created_at' => now(),
            ],
        ];

        DB::table('needs')->upsert($needs, ['id']);

        // 4. Wallet Transactions (Kas Kontrakan)
        DB::table('wallet_transactions')->insert([
            ['house_id' => 'house_utama', 'actor_id' => 'user_ghozi', 'type' => 'INCOME', 'amount' => 150000, 'description' => 'Iuran kas bulanan November - Ghozi, Budi, Dimas', 'category' => 'Iuran', 'created_at' => now()->subDays(5)],
            ['house_id' => 'house_utama', 'actor_id' => 'user_rian', 'type' => 'INCOME', 'amount' => 150000, 'description' => 'Iuran kas bulanan November - Rian, Fajar, Ilham', 'category' => 'Iuran', 'created_at' => now()->subDays(4)],
            ['house_id' => 'house_utama', 'actor_id' => 'user_ghozi', 'type' => 'EXPENSE', 'amount' => 45000, 'description' => 'Beli sapu ijuk baru & kantong sampah besar', 'category' => 'Kebersihan', 'created_at' => now()->subDays(2)],
        ]);

        // 5. Electricity Meters
        DB::table('electricity_meters')->upsert([
            [
                'id' => 'meter_lt1',
                'house_id' => 'house_utama',
                'name' => 'Meteran Lantai 1',
                'meter_number' => '32145678901',
                'location' => 'Depan Kamar 1',
                'power_va' => 1300,
                'tariff_per_kwh' => 1444.70,
                'created_at' => now(),
            ],
            [
                'id' => 'meter_lt2',
                'house_id' => 'house_utama',
                'name' => 'Meteran Lantai 2',
                'meter_number' => '32145678902',
                'location' => 'Balkon Atas',
                'power_va' => 1300,
                'tariff_per_kwh' => 1444.70,
                'created_at' => now(),
            ],
        ], ['id']);

        // 6. Chores (Piket)
        DB::table('chores')->upsert([
            [
                'id' => 'chore_dapur',
                'house_id' => 'house_utama',
                'title' => 'Piket Dapur & Cuci Piring',
                'area' => 'Dapur',
                'day_of_week' => (int)date('N'),
                'frequency' => 'daily',
                'assignee_id' => 'user_budi',
                'status' => 'PENDING',
                'fine_amount' => 5000,
                'created_at' => now(),
            ],
            [
                'id' => 'chore_ruang_tengah',
                'house_id' => 'house_utama',
                'title' => 'Sapu & Pel Ruang Tengah',
                'area' => 'Ruang Tengah',
                'day_of_week' => (int)date('N'),
                'frequency' => 'daily',
                'assignee_id' => 'user_ghozi',
                'status' => 'COMPLETED',
                'fine_amount' => 5000,
                'created_at' => now(),
            ],
        ], ['id']);

        // 7. Announcements
        DB::table('announcements')->upsert([
            [
                'id' => 'ann_01',
                'house_id' => 'house_utama',
                'creator_id' => 'user_ghozi',
                'title' => 'Kerja Bakti Bersama Hari Minggu',
                'content' => 'Teman-teman kontrakan, hari Minggu jam 08.00 pagi kita ada kerja bakti bersama bersihkan saluran air dan potong rumput depan ya.',
                'category' => 'INFO',
                'is_pinned' => 1,
                'created_at' => now(),
            ],
        ], ['id']);

        // 8. House Contacts
        DB::table('house_contacts')->upsert([
            [
                'id' => 'hc_01',
                'house_id' => 'house_utama',
                'name' => 'Ibu Kos (Bu Hj. Siti)',
                'role' => 'Pemilik Rumah',
                'phone' => '081298765432',
                'notes' => 'Hubungi jika ada kerusakan atap besar atau bayar sewa tahunan',
                'created_at' => now(),
            ],
            [
                'id' => 'hc_02',
                'house_id' => 'house_utama',
                'name' => 'Pak Joko (Teknisi Listrik/Pompa)',
                'role' => 'Teknisi',
                'phone' => '081345678910',
                'notes' => 'Teknisi langganan Pak RT untuk perbaikan pompa air',
                'created_at' => now(),
            ],
        ], ['id']);

        // 9. Calendar Events
        DB::table('calendar_events')->upsert([
            [
                'id' => 'cal_01',
                'house_id' => 'house_utama',
                'title' => 'Kerja Bakti Kontrakan',
                'description' => 'Bersih-bersih saluran air dan halaman depan',
                'date' => date('Y-m-d', strtotime('+3 days')),
                'type' => 'AGENDA',
                'color' => '#10b981',
                'creator_id' => 'user_ghozi',
                'created_at' => now(),
            ],
            [
                'id' => 'cal_02',
                'house_id' => 'house_utama',
                'title' => 'Laprak Bareng PBW',
                'description' => 'Belajar dan selesaikan tugas besar bersama di ruang tengah',
                'date' => date('Y-m-d', strtotime('+1 day')),
                'type' => 'AGENDA',
                'color' => '#3b82f6',
                'creator_id' => 'user_ghozi',
                'created_at' => now(),
            ],
        ], ['id']);

        // 10. Polls
        DB::table('polls')->upsert([
            [
                'id' => 'poll_01',
                'house_id' => 'house_utama',
                'creator_id' => 'user_ghozi',
                'title' => 'Pengadaan Kipas Angin Ruang Tengah',
                'description' => 'Apakah kita perlu patungan beli kipas angin gantung untuk ruang tengah?',
                'options' => json_encode(['Setuju, patungan rata (estimasi Rp35k/orang)', 'Tidak perlu, sudah cukup', 'Bawa kipas pribadi saja']),
                'is_active' => 1,
                'created_at' => now(),
            ],
        ], ['id']);

        // Reset auto-increment sequences for PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            $tables = ['users', 'house_members', 'duty_logs', 'wallet_transactions', 'poll_votes', 'personal_transactions', 'realtime_events', 'chore_logs', 'failed_jobs', 'jobs', 'migrations'];
            foreach ($tables as $t) {
                try {
                    DB::statement("SELECT setval(pg_get_serial_sequence('{$t}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$t}\"), 1))");
                } catch (\Throwable $e) {}
            }
        }
    }
}
