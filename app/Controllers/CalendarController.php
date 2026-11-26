<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\CalendarEvent;
use App\Models\Need;
use App\Models\Purchase;

class CalendarController
{
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $year = (int)$request->get('year', (int)date('Y'));
        $month = (int)$request->get('month', (int)date('n'));

        if ($month < 1) {
            $month = 12;
            $year--;
        } elseif ($month > 12) {
            $month = 1;
            $year++;
        }

        // 1. Get calendar events (both purchases and custom agendas)
        $events = CalendarEvent::getEventsForMonth($houseId, $year, $month);

        // Group events by day (YYYY-MM-DD)
        $eventsByDate = [];
        foreach ($events as $event) {
            $d = $event['date'];
            $eventsByDate[$d][] = $event;
        }

        // 2. Calculate consumption duration statistics for needs
        $needs = Need::getAllByHouse($houseId);
        $consumptionStats = [];

        foreach ($needs as $need) {
            $purchases = Purchase::getHistoryByNeed($need['id'], 10);
            if (count($purchases) >= 2) {
                // Calculate average days between consecutive purchases
                $intervals = [];
                for ($i = 0; $i < count($purchases) - 1; $i++) {
                    $t1 = strtotime($purchases[$i]['date']);
                    $t2 = strtotime($purchases[$i + 1]['date']);
                    $diffDays = (int)round(abs($t1 - $t2) / 86400);
                    if ($diffDays > 0) {
                        $intervals[] = $diffDays;
                    }
                }
                $avgDuration = count($intervals) > 0 ? (int)round(array_sum($intervals) / count($intervals)) : $need['average_consumption_days'];
            } else {
                $avgDuration = (int)$need['average_consumption_days'];
            }

            $consumptionStats[] = [
                'name' => $need['name'],
                'color' => $need['color'],
                'icon' => $need['icon'],
                'avg_duration' => $avgDuration,
                'last_purchased_at' => $need['last_purchased_at'],
                'expected_depleted_at' => $need['expected_depleted_at'],
            ];
        }

        return Response::html(View::render('calendar/index', [
            'year' => $year,
            'month' => $month,
            'eventsByDate' => $eventsByDate,
            'consumptionStats' => $consumptionStats,
            'needs' => $needs,
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function storeEvent(Request $request): Response
    {
        $houseId = Auth::houseId();
        $title = trim((string)$request->get('title', ''));
        $description = trim((string)$request->get('description', ''));
        $date = (string)$request->get('date', date('Y-m-d'));
        $color = (string)$request->get('color', '#3b82f6');

        if (empty($title) || empty($date)) {
            return Response::redirect('/calendar?error=Judul agenda dan tanggal wajib diisi');
        }

        CalendarEvent::create([
            'house_id' => $houseId,
            'title' => $title,
            'description' => $description,
            'date' => $date,
            'type' => 'AGENDA',
            'color' => $color,
            'creator_id' => Auth::uid(),
        ]);

        return Response::redirect('/calendar?success=Agenda kontrakan berhasil ditambahkan!');
    }

    public function updateEvent(Request $request): Response
    {
        $houseId = Auth::houseId();
        $id = (string)$request->get('event_id', '');
        $event = CalendarEvent::findById($id, $houseId);

        if (!$event) {
            return Response::redirect('/calendar?error=Data agenda tidak ditemukan');
        }

        // Only Admin or the creator can edit
        if (!Auth::isAdmin() && $event['creator_id'] !== Auth::uid()) {
            return Response::redirect('/calendar?error=Hanya Admin atau pembuat agenda yang dapat mengubah agenda ini');
        }

        $title = trim((string)$request->get('title', $event['title']));
        $description = trim((string)$request->get('description', $event['description'] ?? ''));
        $date = (string)$request->get('date', $event['date']);
        $color = (string)$request->get('color', $event['color'] ?? '#3b82f6');

        if (empty($title) || empty($date)) {
            return Response::redirect('/calendar?error=Judul agenda dan tanggal wajib diisi');
        }

        CalendarEvent::update($id, $houseId, [
            'title' => $title,
            'description' => $description,
            'date' => $date,
            'color' => $color,
        ]);

        return Response::redirect('/calendar?success=Agenda berhasil diperbarui!');
    }

    public function deleteEvent(Request $request): Response
    {
        $houseId = Auth::houseId();
        $id = (string)$request->get('event_id', '');
        $redirectTo = (string)$request->get('redirect_to', '/calendar');
        if (!str_starts_with($redirectTo, '/')) $redirectTo = '/calendar';
        $sep = str_contains($redirectTo, '?') ? '&' : '?';

        $event = CalendarEvent::findById($id, $houseId);

        if (!$event) {
            return Response::redirect($redirectTo . $sep . 'error=Data agenda tidak ditemukan');
        }

        // Only Admin or the creator can delete
        if (!Auth::isAdmin() && $event['creator_id'] !== Auth::uid()) {
            return Response::redirect($redirectTo . $sep . 'error=Hanya Admin atau pembuat agenda yang dapat menghapus agenda ini');
        }

        CalendarEvent::delete($id, $houseId);
        return Response::redirect($redirectTo . $sep . 'success=Agenda ' . urlencode($event['title']) . ' berhasil dihapus');
    }

    public function updatePurchase(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/calendar?error=Hanya Admin yang dapat mengedit catatan pembelian');
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('purchase_id', '');
        $amount = (int)$request->get('amount', 0);
        $notes = trim((string)$request->get('notes', ''));
        $date = (string)$request->get('date', date('Y-m-d'));

        if (empty($id) || $amount <= 0 || $amount > 100_000_000) {
            return Response::redirect('/calendar?error=Nominal pembelian tidak valid (harus lebih besar dari Rp 0)');
        }

        $purchase = Database::fetchOne("SELECT * FROM purchases WHERE id = :id AND house_id = :h", [
            'id' => $id,
            'h' => $houseId,
        ]);

        if (!$purchase) {
            return Response::redirect('/calendar?error=Data pembelian tidak ditemukan');
        }

        Database::execute("UPDATE purchases SET amount = :amt, notes = :notes, date = :date WHERE id = :id AND house_id = :h", [
            'amt' => $amount,
            'notes' => $notes,
            'date' => $date,
            'id' => $id,
            'h' => $houseId,
        ]);

        // Also update last_amount on need if this is the most recent purchase
        $latest = Database::fetchOne("SELECT id FROM purchases WHERE need_id = :nid ORDER BY date DESC, created_at DESC LIMIT 1", ['nid' => $purchase['need_id']]);
        if ($latest && $latest['id'] === $id) {
            Database::execute("UPDATE needs SET last_amount = :amt WHERE id = :nid AND house_id = :h", [
                'amt' => $amount,
                'nid' => $purchase['need_id'],
                'h' => $houseId,
            ]);
        }

        return Response::redirect('/calendar?success=Catatan pembelian belanja berhasil diperbarui!');
    }

    public function deletePurchase(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/calendar?error=Hanya Admin yang dapat menghapus catatan pembelian');
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('purchase_id', '');
        $redirectTo = (string)$request->get('redirect_to', '/calendar');
        if (!str_starts_with($redirectTo, '/')) $redirectTo = '/calendar';
        $sep = str_contains($redirectTo, '?') ? '&' : '?';

        $purchase = Database::fetchOne("SELECT * FROM purchases WHERE id = :id AND house_id = :h", [
            'id' => $id,
            'h' => $houseId,
        ]);

        if (!$purchase) {
            return Response::redirect($redirectTo . $sep . 'error=Data pembelian tidak ditemukan');
        }

        Database::execute("DELETE FROM purchases WHERE id = :id AND house_id = :h", [
            'id' => $id,
            'h' => $houseId,
        ]);

        // Sync corresponding need state after deletion
        $needId = $purchase['need_id'];
        $previous = Database::fetchOne(
            "SELECT * FROM purchases WHERE need_id = :nid AND house_id = :h ORDER BY date DESC, created_at DESC LIMIT 1",
            ['nid' => $needId, 'h' => $houseId]
        );

        if ($previous) {
            Database::execute(
                "UPDATE needs SET 
                    last_purchaser_id = :pid, 
                    last_amount = :amt, 
                    last_purchased_at = :pdate,
                    status = 'AVAILABLE'
                 WHERE id = :nid AND house_id = :h",
                [
                    'pid' => $previous['purchaser_id'],
                    'amt' => $previous['amount'],
                    'pdate' => $previous['date'] . ' ' . date('H:i:s', strtotime($previous['created_at'])),
                    'nid' => $needId,
                    'h' => $houseId
                ]
            );
        } else {
            Database::execute(
                "UPDATE needs SET 
                    last_purchaser_id = NULL, 
                    last_amount = 0, 
                    last_purchased_at = NULL,
                    expected_depleted_at = NULL,
                    status = 'AVAILABLE'
                 WHERE id = :nid AND house_id = :h",
                ['nid' => $needId, 'h' => $houseId]
            );
        }

        return Response::redirect($redirectTo . $sep . 'success=Catatan pembelian berhasil dihapus dari kalender!');
    }

    /**
     * Export calendar events & agendas to RFC 5545 iCalendar (.ics) stream.
     * Supports 1-click import and live subscription from Google Calendar / Apple Calendar.
     */
    public function exportIcal(Request $request): Response
    {
        $houseId = Auth::houseId();
        $token = $request->get('token');

        // Allow token-based subscription for external calendar apps (Google Calendar, Apple Calendar)
        $houseName = 'Rumah Kontrakan';
        if (!empty($token)) {
            $house = Database::fetchOne(
                "SELECT id, name FROM houses WHERE invite_code = :c OR MD5(CONCAT('ktrk_', id)) = :t",
                ['c' => $token, 't' => $token]
            );
            if ($house) {
                $houseId = $house['id'];
                $houseName = $house['name'];
            }
        } elseif ($houseId) {
            $house = Database::fetchOne("SELECT name FROM houses WHERE id = :h", ['h' => $houseId]);
            if ($house) {
                $houseName = $house['name'] ?? 'Rumah Kontrakan';
            }
        }

        if (!$houseId) {
            return Response::text("Akses kalender tidak sah. Sertakan token langganan atau login terlebih dahulu.", 403);
        }

        // Fetch house events
        $events = Database::fetchAll(
            "SELECT e.*, u.name as creator_name 
             FROM calendar_events e 
             LEFT JOIN users u ON e.creator_id = u.uid 
             WHERE e.house_id = :h 
             ORDER BY e.date DESC LIMIT 150",
            ['h' => $houseId]
        );

        $eol = "\r\n";
        $ics = "BEGIN:VCALENDAR" . $eol;
        $ics .= "VERSION:2.0" . $eol;
        $ics .= "PRODID:-//KontrakanKu//Agenda Rumah//ID" . $eol;
        $ics .= "CALSCALE:GREGORIAN" . $eol;
        $ics .= "METHOD:PUBLISH" . $eol;
        $ics .= "X-WR-CALNAME:KontrakanKu - " . $this->sanitizeIcal($houseName ?? 'Rumah Kontrakan') . $eol;
        $ics .= "X-WR-TIMEZONE:Asia/Jakarta" . $eol;

        foreach ($events as $evt) {
            $dt = str_replace('-', '', (string)$evt['date']);
            $uid = ($evt['id'] ?? uniqid('evt_')) . '@kontrakanku.app';
            $summary = $this->sanitizeIcal($evt['title'] ?? 'Agenda Kontrakan');
            $desc = $this->sanitizeIcal(($evt['description'] ?? '') . ' (Oleh: ' . ($evt['creator_name'] ?? 'Penghuni') . ')');

            $ics .= "BEGIN:VEVENT" . $eol;
            $ics .= "UID:" . $uid . $eol;
            $ics .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . $eol;
            $ics .= "DTSTART;VALUE=DATE:" . $dt . $eol;
            $ics .= "DTEND;VALUE=DATE:" . date('Ymd', strtotime($evt['date'] . ' +1 day')) . $eol;
            $ics .= "SUMMARY:" . $summary . $eol;
            $ics .= "DESCRIPTION:" . $desc . $eol;
            $ics .= "LOCATION:" . $this->sanitizeIcal($houseName ?? 'Rumah Kontrakan') . $eol;
            $ics .= "STATUS:CONFIRMED" . $eol;
            $ics .= "END:VEVENT" . $eol;
        }

        $ics .= "END:VCALENDAR" . $eol;

        return new Response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="kontrakanku-agenda.ics"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    private function sanitizeIcal(string $str): string
    {
        return str_replace(["\r", "\n", ";", ","], ["", " ", "\\;", "\\,"], $str);
    }
}
