<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Announcement;
use App\Models\HouseContact;
use App\Models\Poll;

class BulletinController
{
    /**
     * Render Bulletin Hub (Announcements, Polls & Emergency Contacts).
     */
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $currentUid = Auth::uid();

        $announcements = Announcement::getAllByHouse($houseId);
        $categoryFilter = $request->get('category');
        if (!empty($categoryFilter)) {
            $announcements = array_values(array_filter($announcements, fn($a) => strtoupper($a['category'] ?? '') === strtoupper((string)$categoryFilter)));
        }
        $polls = Poll::getAllByHouse($houseId, $currentUid);
        $contacts = HouseContact::getAllByHouse($houseId);

        $activeTab = (string)$request->get('tab', 'announcements');
        if (!in_array($activeTab, ['announcements', 'polls', 'contacts'], true)) {
            $activeTab = 'announcements';
        }

        return Response::html(View::render('bulletin/index', [
            'announcements' => $announcements,
            'polls' => $polls,
            'contacts' => $contacts,
            'activeTab' => $activeTab,
            'isAdmin' => Auth::isAdmin(),
            'currentUid' => $currentUid,
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    /**
     * Store new announcement (Admin only).
     */
    public function storeAnnouncement(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'announcements', $request);
        }

        if (!Auth::isAdmin()) {
            return $this->errorRedirect('Hanya Admin yang berwenang membuat pengumuman baru.', 'announcements', $request);
        }

        $title = trim((string)$request->get('title', ''));
        $content = trim((string)$request->get('content', ''));
        $category = strtoupper(trim((string)$request->get('category', 'INFO')));
        $isPinned = !empty($request->get('is_pinned')) ? 1 : 0;

        if (empty($title)) {
            return $this->errorRedirect('Judul pengumuman wajib diisi.', 'announcements', $request);
        }

        if (mb_strlen($title) > 160) {
            return $this->errorRedirect('Judul pengumuman maksimal 160 karakter.', 'announcements', $request);
        }

        if (empty($content)) {
            return $this->errorRedirect('Isi konten pengumuman wajib diisi.', 'announcements', $request);
        }

        if (!in_array($category, ['INFO', 'URGENT', 'RULE'], true)) {
            $category = 'INFO';
        }

        Announcement::create([
            'house_id' => Auth::houseId(),
            'creator_id' => Auth::uid(),
            'title' => $title,
            'content' => $content,
            'category' => $category,
            'is_pinned' => $isPinned,
        ]);

        return $this->successRedirect('Pengumuman berhasil dipublikasikan ke seluruh penghuni!', 'announcements', $request);
    }

    /**
     * Delete announcement (Admin only).
     */
    public function deleteAnnouncement(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'announcements', $request);
        }

        if (!Auth::isAdmin()) {
            return $this->errorRedirect('Hanya Admin yang berwenang menghapus pengumuman.', 'announcements', $request);
        }

        $id = trim((string)$request->get('id', ''));
        if (empty($id)) {
            return $this->errorRedirect('ID pengumuman tidak valid.', 'announcements', $request);
        }

        Announcement::delete($id, Auth::houseId());

        return $this->successRedirect('Pengumuman berhasil dihapus.', 'announcements', $request);
    }

    /**
     * Store new emergency or important house contact (Admin only).
     */
    public function storeContact(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'contacts', $request);
        }

        if (!Auth::isAdmin()) {
            return $this->errorRedirect('Hanya Admin yang berwenang menambah kontak penting kontrakan.', 'contacts', $request);
        }

        $name = trim((string)$request->get('name', ''));
        $role = trim((string)$request->get('role', ''));
        $phone = trim((string)$request->get('phone', ''));
        $notes = trim((string)$request->get('notes', ''));

        if (!empty($phone)) {
            $phone = format_phone_wa($phone);
        }

        if (empty($name)) {
            return $this->errorRedirect('Nama kontak / vendor wajib diisi.', 'contacts', $request);
        }

        if (empty($role)) {
            return $this->errorRedirect('Peran atau kategori kontak wajib diisi.', 'contacts', $request);
        }

        if (empty($phone)) {
            return $this->errorRedirect('Nomor WhatsApp / Telepon wajib diisi.', 'contacts', $request);
        }

        HouseContact::create([
            'house_id' => Auth::houseId(),
            'name' => $name,
            'role' => $role,
            'phone' => $phone,
            'notes' => $notes !== '' ? $notes : null,
        ]);

        return $this->successRedirect('Kontak penting berhasil ditambahkan ke buku kontak kontrakan!', 'contacts', $request);
    }

    /**
     * Delete emergency contact (Admin only).
     */
    public function deleteContact(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'contacts', $request);
        }

        if (!Auth::isAdmin()) {
            return $this->errorRedirect('Hanya Admin yang berwenang menghapus kontak penting.', 'contacts', $request);
        }

        $id = trim((string)$request->get('id', ''));
        if (empty($id)) {
            return $this->errorRedirect('ID kontak tidak valid.', 'contacts', $request);
        }

        HouseContact::delete($id, Auth::houseId());

        return $this->successRedirect('Kontak berhasil dihapus dari buku kontak.', 'contacts', $request);
    }

    /**
     * Export contacts to CSV or JSON.
     */
    public function exportContacts(Request $request): Response
    {
        $houseId = Auth::houseId();
        $contacts = HouseContact::getAllByHouse($houseId);
        $format = strtolower((string)$request->get('format', 'csv'));

        if ($format === 'json') {
            $data = array_map(function ($c) {
                return [
                    'name' => $c['name'],
                    'role' => $c['role'],
                    'phone' => $c['phone'],
                    'notes' => $c['notes'] ?? '',
                ];
            }, $contacts);

            return Response::download(
                json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'kontak_kontrakan_' . date('Ymd_His') . '.json',
                'application/json; charset=utf-8'
            );
        }

        // Default CSV with UTF-8 BOM
        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Nama Lengkap', 'Peran / Kategori', 'Nomor Telepon / WA', 'Catatan Tambahan']);

        foreach ($contacts as $c) {
            fputcsv($output, [
                $c['name'],
                $c['role'],
                $c['phone'],
                $c['notes'] ?? ''
            ]);
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return Response::download(
            $csvContent,
            'kontak_kontrakan_' . date('Ymd_His') . '.csv',
            'text/csv; charset=utf-8'
        );
    }

    /**
     * Download sample CSV template for contacts.
     */
    public function templateContacts(Request $request): Response
    {
        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Nama Lengkap', 'Peran / Kategori', 'Nomor Telepon / WA', 'Catatan Tambahan']);
        fputcsv($output, ['Pak RT Bambang', 'Ketua RT 04', '081234567890', 'Lapor tamu menginap > 24 jam']);
        fputcsv($output, ['Depot Bu Siti', 'Tukang Galon & Gas', '082198765432', 'Pesan via WA gratis antar ke dapur']);
        fputcsv($output, ['Mas Eko Teknisi', 'Teknisi WiFi / Internet', '085711223344', 'Hubungi jika modem loss merah']);

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return Response::download(
            $csvContent,
            'template_import_kontak_kontrakan.csv',
            'text/csv; charset=utf-8'
        );
    }

    /**
     * Import contacts from CSV or JSON.
     */
    public function importContacts(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'contacts', $request);
        }

        if (!Auth::isAdmin()) {
            return $this->errorRedirect('Hanya Admin yang berwenang mengimpor buku kontak kontrakan.', 'contacts', $request);
        }

        if (!isset($_FILES['contacts_file']) || $_FILES['contacts_file']['error'] !== UPLOAD_ERR_OK) {
            return $this->errorRedirect('Silakan pilih berkas CSV atau JSON yang valid untuk diimpor.', 'contacts', $request);
        }

        $file = $_FILES['contacts_file'];
        $filename = $file['name'];
        $tmpPath = $file['tmp_name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $houseId = Auth::houseId();
        $importedCount = 0;

        if ($ext === 'json') {
            $content = file_get_contents($tmpPath);
            $items = json_decode($content, true);
            if (!is_array($items)) {
                return $this->errorRedirect('Format berkas JSON tidak valid atau rusak.', 'contacts', $request);
            }

            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $name = trim((string)($item['name'] ?? $item['nama'] ?? ''));
                $role = trim((string)($item['role'] ?? $item['kategori'] ?? $item['peran'] ?? 'Umum'));
                $phone = format_phone_wa(trim((string)($item['phone'] ?? $item['telepon'] ?? $item['no_hp'] ?? '')));
                $notes = trim((string)($item['notes'] ?? $item['catatan'] ?? ''));

                if (!empty($name) && !empty($phone)) {
                    HouseContact::create([
                        'house_id' => $houseId,
                        'name' => $name,
                        'role' => $role !== '' ? $role : 'Umum',
                        'phone' => $phone,
                        'notes' => $notes !== '' ? $notes : null,
                    ]);
                    $importedCount++;
                }
            }
        } elseif ($ext === 'csv' || $ext === 'txt') {
            $handle = fopen($tmpPath, 'r');
            if ($handle === false) {
                return $this->errorRedirect('Gagal membaca berkas CSV yang diunggah.', 'contacts', $request);
            }

            // Detect delimiter (comma or semicolon)
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (strpos($firstLine, ';') !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

            $rowIndex = 0;
            while (($row = fgetcsv($handle, 4096, $delimiter)) !== false) {
                $rowIndex++;
                if (empty($row) || (count($row) === 1 && trim((string)$row[0]) === '')) {
                    continue;
                }

                // Skip header row if first cell looks like a header
                $cell0 = strtolower(trim((string)$row[0]));
                if ($rowIndex === 1 && (str_contains($cell0, 'nama') || str_contains($cell0, 'name'))) {
                    continue;
                }

                $name = trim((string)($row[0] ?? ''));
                $role = trim((string)($row[1] ?? 'Umum'));
                $phone = format_phone_wa(trim((string)($row[2] ?? '')));
                $notes = trim((string)($row[3] ?? ''));

                if (!empty($name) && !empty($phone)) {
                    HouseContact::create([
                        'house_id' => $houseId,
                        'name' => $name,
                        'role' => $role !== '' ? $role : 'Umum',
                        'phone' => $phone,
                        'notes' => $notes !== '' ? $notes : null,
                    ]);
                    $importedCount++;
                }
            }
            fclose($handle);
        } else {
            return $this->errorRedirect('Format berkas tidak didukung. Harap unggah berkas berekstensi .CSV atau .JSON.', 'contacts', $request);
        }

        return $this->successRedirect("Berhasil mengimpor {$importedCount} kontak penting ke buku kontak kontrakan!", 'contacts', $request);
    }

    /**
     * Store new poll (Any resident or admin).
     * Must have at least 2 non-empty options.
     */
    public function storePoll(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'polls', $request);
        }

        $title = trim((string)$request->get('title', ''));
        $description = trim((string)$request->get('description', ''));

        if (empty($title)) {
            return $this->errorRedirect('Topik musyawarah / judul polling wajib diisi.', 'polls', $request);
        }

        // Parse options (support either array or newline-delimited text)
        $rawOptions = $request->get('options', []);
        $cleanOptions = [];

        if (is_array($rawOptions)) {
            foreach ($rawOptions as $opt) {
                $cleaned = trim((string)$opt);
                if ($cleaned !== '') {
                    $cleanOptions[] = $cleaned;
                }
            }
        } elseif (is_string($rawOptions)) {
            $lines = explode("\n", $rawOptions);
            foreach ($lines as $line) {
                $cleaned = trim($line);
                if ($cleaned !== '') {
                    $cleanOptions[] = $cleaned;
                }
            }
        }

        if (count($cleanOptions) < 2) {
            return $this->errorRedirect('Polling musyawarah wajib memiliki minimal 2 pilihan opsi.', 'polls', $request);
        }

        Poll::create([
            'house_id' => Auth::houseId(),
            'creator_id' => Auth::uid(),
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'options' => $cleanOptions,
            'is_active' => 1,
        ]);

        return $this->successRedirect('Topik musyawarah dan polling berhasil dibuka!', 'polls', $request);
    }

    /**
     * Record a vote for the authenticated user.
     * Prevents double voting per user per poll.
     */
    public function votePoll(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'polls', $request);
        }

        $pollId = trim((string)$request->get('poll_id', ''));
        $optionIndex = $request->get('option_index');

        if ($pollId === '' || $optionIndex === null || !is_numeric($optionIndex)) {
            return $this->errorRedirect('Pilihan opsi suara tidak valid.', 'polls', $request);
        }

        $success = Poll::vote($pollId, Auth::uid(), (int)$optionIndex, Auth::houseId());

        if (!$success) {
            return $this->errorRedirect('Gagal memberikan suara: Anda sudah pernah memilih atau polling telah ditutup.', 'polls', $request);
        }

        return $this->successRedirect('Suara Anda berhasil dicatat dalam musyawarah!', 'polls', $request);
    }

    /**
     * Delete a poll (Admin or Poll Creator only).
     */
    public function deletePoll(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return $this->errorRedirect('Token keamanan sesi tidak valid atau telah kadaluarsa.', 'polls', $request);
        }

        $pollId = trim((string)$request->get('poll_id', ''));
        if (empty($pollId)) {
            return $this->errorRedirect('ID polling tidak valid.', 'polls', $request);
        }

        $poll = Poll::findById($pollId, Auth::houseId());
        if (!$poll) {
            return $this->errorRedirect('Polling tidak ditemukan.', 'polls', $request);
        }

        // Only Admin or Creator can delete
        if (!Auth::isAdmin() && $poll['creator_id'] !== Auth::uid()) {
            return $this->errorRedirect('Anda tidak berhak menghapus polling ini (hanya Admin atau pembuat yang diizinkan).', 'polls', $request);
        }

        Poll::delete($pollId, Auth::houseId());

        return $this->successRedirect('Polling musyawarah berhasil dihapus.', 'polls', $request);
    }

    /**
     * Helper for unified error redirect / JSON response.
     */
    private function errorRedirect(string $message, string $tab, Request $request): Response
    {
        if ($request->isAjax()) {
            return Response::json(['success' => false, 'error' => $message], 400);
        }
        return Response::redirect('/bulletin?tab=' . urlencode($tab) . '&error=' . urlencode($message));
    }

    /**
     * Helper for unified success redirect / JSON response.
     */
    private function successRedirect(string $message, string $tab, Request $request): Response
    {
        if ($request->isAjax()) {
            return Response::json(['success' => true, 'message' => $message]);
        }
        return Response::redirect('/bulletin?tab=' . urlencode($tab) . '&success=' . urlencode($message));
    }
}
