<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

class SearchController
{
    private array $menuCatalog = [
        [
            'title' => 'Dashboard Utama',
            'description' => 'Statistik keuangan, giliran piket, dan tagihan aktif',
            'category' => 'Menu Utama',
            'url' => '/',
            'icon' => 'layout-dashboard',
            'keywords' => 'home beranda status kas saldo statistik dashboard ringkasan',
        ],
        [
            'title' => 'Kebutuhan Komunal',
            'description' => 'Stok galon, gas LPG, minyak, listrik token, dan giliran beli',
            'category' => 'Menu Utama',
            'url' => '/needs',
            'icon' => 'shopping-cart',
            'keywords' => 'kebutuhan barang belanja galon gas minyak lpg token listrik rotasi piket needs',
        ],
        [
            'title' => 'Jadwal Piket & Kebersihan',
            'description' => 'Jadwal piket mingguan, penanggung jawab area, dan denda kas',
            'category' => 'Menu Utama',
            'url' => '/chores',
            'icon' => 'sparkles',
            'keywords' => 'piket kebersihan jadwal sapu pel cuci piring sampah kamar mandi toilet dapur chores',
        ],
        [
            'title' => 'Catat Belanja Baru',
            'description' => 'Input pembelian barang kebutuhan yang baru saja dibeli',
            'category' => 'Aksi Cepat',
            'url' => '/needs/create',
            'icon' => 'plus-circle',
            'keywords' => 'catat belanja beli baru pengeluaran input nota struk beli barang',
        ],
        [
            'title' => 'Keuangan & Split Bill',
            'description' => 'Buku kas kontrakan, patungan tagihan, dan pelunasan hutang',
            'category' => 'Menu Utama',
            'url' => '/finance',
            'icon' => 'receipt',
            'keywords' => 'keuangan uang kas split bill patungan tagihan wifi listrik bayar hutang piutang',
        ],
        [
            'title' => 'Estimator & Manajemen Token Listrik PLN',
            'description' => 'Monitoring kWh meteran, estimasi sisa hari pemakaian & riwayat kode token PLN',
            'category' => 'Menu Utama',
            'url' => '/electricity',
            'icon' => 'zap',
            'keywords' => 'listrik pln token kwh meteran pulsa listrik prabayar stroom estimasi daya',
        ],
        [
            'title' => 'Kalender & Agenda',
            'description' => 'Jadwal jatuh tempo sewa, iuran bulanan, dan agenda bersama',
            'category' => 'Menu Utama',
            'url' => '/calendar',
            'icon' => 'calendar',
            'keywords' => 'kalender jadwal agenda jatuh tempo sewa iuran kerja bakti kumpul pertemuan',
        ],
        [
            'title' => 'Lapor Fasilitas & Kerusakan',
            'description' => 'Lapor keran bocor, genteng bocor, lampu mati, wifi bermasalah',
            'category' => 'Menu Utama',
            'url' => '/maintenance',
            'icon' => 'wrench',
            'keywords' => 'lapor fasilitas komplain rusak perbaikan service tukang genteng keran ac lampu',
        ],
        [
            'title' => 'Ruang Musyawarah, Pengumuman & Kontak',
            'description' => 'Mading pengumuman, voting musyawarah kontrakan & buku kontak darurat',
            'category' => 'Menu Utama',
            'url' => '/bulletin',
            'icon' => 'megaphone',
            'keywords' => 'musyawarah mading pengumuman voting polling kontak darurat bapak kos rt wifi galon telepon wa',
        ],
        [
            'title' => 'Kelola Penghuni Kontrakan',
            'description' => 'Daftar warga, tambah penghuni baru, atur role & reset sandi',
            'category' => 'Administrasi',
            'url' => '/admin/users',
            'icon' => 'users',
            'keywords' => 'admin penghuni anggota warga kelola tambah akun reset sandi role',
        ],
        [
            'title' => 'Profil & QRIS Saya',
            'description' => 'Pengaturan data diri, ganti kata sandi, dan kelola QRIS bank',
            'category' => 'Pengaturan Akun',
            'url' => '/profile',
            'icon' => 'qr-code',
            'keywords' => 'profil akun saya qris sandi password bank e-wallet gopay bca dana rekening',
        ],
    ];

    public function search(Request $request): Response
    {
        $q = trim((string)$request->get('q', ''));
        $houseId = Auth::houseId();
        $results = [
            'query' => $q,
            'menus' => [],
            'users' => [],
            'needs' => [],
            'expenses' => [],
            'maintenance' => [],
            'calendar' => [],
            'total' => 0,
        ];

        // 1. Search Menus
        $qLower = strtolower($q);
        foreach ($this->menuCatalog as $menu) {
            if ($q === '' || str_contains(strtolower($menu['title']), $qLower) || 
                str_contains(strtolower($menu['description']), $qLower) || 
                str_contains(strtolower($menu['keywords']), $qLower)) {
                $results['menus'][] = $menu;
            }
        }

        if ($q !== '') {
            $results['menus'] = array_slice($results['menus'], 0, 4);
        } else {
            $results['menus'] = array_slice($results['menus'], 0, 6);
        }

        // 2. Search Users (Penghuni) + Stats Belanja (Berapa kali beli)
        $userSql = "
            SELECT u.id, u.uid, u.name, u.username, u.email, u.phone, u.role, u.qris_payload, u.created_at,
                (SELECT COUNT(*) FROM purchases WHERE purchaser_id = u.uid) AS purchase_count,
                (SELECT COALESCE(SUM(amount), 0) FROM purchases WHERE purchaser_id = u.uid) AS total_purchased_amount,
                (SELECT COUNT(*) FROM expenses WHERE payer_id = u.uid) AS split_count,
                (SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE payer_id = u.uid) AS total_split_amount
            FROM users u
            WHERE u.house_id = :h AND u.is_active = 1
        ";
        $params = ['h' => $houseId];
        if ($q !== '') {
            $userSql .= " AND (u.name LIKE :q OR u.username LIKE :q OR u.email LIKE :q OR u.phone LIKE :q)";
            $params['q'] = "%{$q}%";
        }
        $userSql .= " ORDER BY u.name ASC LIMIT 6";
        $results['users'] = Database::fetchAll($userSql, $params);

        if ($q !== '') {
            $like = "%{$q}%";

            // 3. Search Needs (Kebutuhan Komunal)
            $needsSql = "
                SELECT n.id, n.name, n.category, n.status, n.last_amount, n.last_purchased_at,
                       u.name AS last_purchaser_name
                FROM needs n
                LEFT JOIN users u ON n.last_purchaser_id = u.uid
                WHERE n.house_id = :h AND (n.name LIKE :q OR n.category LIKE :q OR n.notes LIKE :q)
                ORDER BY n.name ASC LIMIT 5
            ";
            $results['needs'] = Database::fetchAll($needsSql, ['h' => $houseId, 'q' => $like]);

            // 4. Search Expenses (Split Bill)
            $expSql = "
                SELECT e.id, e.title, e.amount, e.category, e.date, e.status,
                       u.name AS payer_name
                FROM expenses e
                LEFT JOIN users u ON e.payer_id = u.uid
                WHERE e.house_id = :h AND (e.title LIKE :q OR e.category LIKE :q OR e.notes LIKE :q)
                ORDER BY e.date DESC LIMIT 5
            ";
            $results['expenses'] = Database::fetchAll($expSql, ['h' => $houseId, 'q' => $like]);

            // 5. Search Maintenance Tasks
            $maintSql = "
                SELECT m.id, m.title, m.category, m.status, m.cost_estimate, m.date,
                       u.name AS reporter_name
                FROM maintenance_tasks m
                LEFT JOIN users u ON m.reporter_id = u.uid
                WHERE m.house_id = :h AND (m.title LIKE :q OR m.category LIKE :q OR m.description LIKE :q)
                ORDER BY m.date DESC LIMIT 5
            ";
            $results['maintenance'] = Database::fetchAll($maintSql, ['h' => $houseId, 'q' => $like]);

            // 6. Search Calendar Events
            $calSql = "
                SELECT c.id, c.title, c.description, c.date, c.type, c.color
                FROM calendar_events c
                WHERE c.house_id = :h AND (c.title LIKE :q OR c.description LIKE :q)
                ORDER BY c.date ASC LIMIT 5
            ";
            $results['calendar'] = Database::fetchAll($calSql, ['h' => $houseId, 'q' => $like]);
        }

        $results['total'] = count($results['menus']) + count($results['users']) + 
                            count($results['needs']) + count($results['expenses']) + 
                            count($results['maintenance']) + count($results['calendar']);

        return Response::json($results);
    }
}
