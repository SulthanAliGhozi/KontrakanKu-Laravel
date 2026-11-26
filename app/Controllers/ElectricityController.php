<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ElectricityMeter;
use App\Models\ElectricityToken;
use App\Models\User;

class ElectricityController
{
    /**
     * Display the Electricity Hub dashboard:
     * - Multi-meter support (2 or more PLN meters per house)
     * - Independent meter digital boxes with live status & countdown
     * - Average daily/weekly consumption rates & days remaining per meter
     * - Filterable purchase history with one-click copy
     * - New token purchase modal form with meter selection
     */
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $selectedMeterId = $request->get('meter_id');
        if (empty($selectedMeterId)) {
            $selectedMeterId = null;
        }

        // 1. Get all meters for this house (auto-ensures 2 default meters if empty)
        $meters = ElectricityMeter::getAllByHouse($houseId);

        // 2. Calculate per-meter live analytics
        $perMeterAnalytics = ElectricityToken::getPerMeterAnalytics($houseId);

        // 3. Get tokens and analytics for the currently selected filter (or all)
        $tokens = ElectricityToken::getAllByHouse($houseId, $selectedMeterId);
        $analytics = ElectricityToken::getConsumptionRate($houseId, $selectedMeterId);
        $members = User::getMembersByHouse($houseId);

        return Response::html(View::render('electricity/index', [
            'meters' => $meters,
            'selectedMeterId' => $selectedMeterId,
            'perMeterAnalytics' => $perMeterAnalytics,
            'tokens' => $tokens,
            'analytics' => $analytics,
            'members' => $members,
            'currentUid' => Auth::uid(),
            'isAdmin' => Auth::isAdmin(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    /**
     * Store a new electricity token purchase.
     * Validates CSRF, token digits, meter selection, and positive amount.
     */
    public function store(Request $request): Response
    {
        // 1. Verify CSRF Token
        if (!verify_csrf($request)) {
            return Response::redirect('/electricity?error=Token keamanan CSRF tidak valid atau sesi telah berakhir. Silakan coba lagi.');
        }

        $houseId = Auth::houseId();
        $meterId = trim((string)$request->get('meter_id', ''));
        $amount = (int)$request->get('amount', 0);
        $rawToken = trim((string)$request->get('token_code', ''));
        $meterNumber = trim((string)$request->get('meter_number', ''));
        $kwh = (float)$request->get('kwh', 0.0);
        $purchaserId = (string)$request->get('purchaser_id', Auth::uid());
        $date = (string)$request->get('date', date('Y-m-d'));
        $notes = trim((string)$request->get('notes', ''));

        // 2. Validate Amount
        if ($amount <= 0) {
            return Response::redirect('/electricity?error=Nominal pembelian token harus lebih besar dari Rp 0.');
        }

        if ($amount > 50_000_000) {
            return Response::redirect('/electricity?error=Nominal pembelian token melebihi batas wajar (maksimal Rp 50.000.000).');
        }

        // 3. Validate Token Code (PLN prepaid tokens are exactly 20 digits)
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawToken);
        if (strlen($cleanDigits) !== 20) {
            return Response::redirect('/electricity?error=Nomor kode token PLN harus terdiri dari 20 digit angka.');
        }

        // 4. Auto-estimate kWh if not filled (PLN tariff ~Rp 1.444,70 / kWh for non-subsidized households)
        if ($kwh <= 0) {
            $kwh = round($amount / 1444.70, 2);
        }

        // 5. If meter_id provided, verify ownership
        if (!empty($meterId)) {
            $meterObj = ElectricityMeter::findById($meterId, $houseId);
            if ($meterObj && empty($meterNumber)) {
                $meterNumber = $meterObj['meter_number'];
            }
        }

        // 6. Save to database
        ElectricityToken::create([
            'house_id' => $houseId,
            'meter_id' => !empty($meterId) ? $meterId : null,
            'purchaser_id' => $purchaserId,
            'meter_number' => !empty($meterNumber) ? $meterNumber : null,
            'token_code' => $cleanDigits,
            'amount' => $amount,
            'kwh' => $kwh,
            'date' => $date,
            'notes' => !empty($notes) ? $notes : null,
        ]);

        $redirectUrl = '/electricity?success=Pembelian token listrik PLN berhasil dicatat!';
        if (!empty($meterId)) {
            $redirectUrl .= '&meter_id=' . urlencode($meterId);
        }

        return Response::redirect($redirectUrl);
    }

    /**
     * Store or update an electricity meter (Admin only).
     */
    public function storeMeter(Request $request): Response
    {
        // 1. Admin Authorization
        if (!Auth::isAdmin()) {
            return Response::redirect('/electricity?error=Hanya Admin kontrakan yang berwenang mengelola meteran listrik.');
        }

        // 2. Verify CSRF Token
        if (!verify_csrf($request)) {
            return Response::redirect('/electricity?error=Token keamanan CSRF tidak valid. Silakan coba lagi.');
        }

        $houseId = Auth::houseId();
        $meterId = trim((string)$request->get('meter_id', ''));
        $name = trim((string)$request->get('name', ''));
        $meterNumber = trim((string)$request->get('meter_number', ''));
        $location = trim((string)$request->get('location', ''));
        $powerVa = (int)$request->get('power_va', 1300);

        if (empty($name) || empty($meterNumber)) {
            return Response::redirect('/electricity?error=Nama meteran dan Nomor meteran PLN wajib diisi.');
        }

        if (!empty($meterId)) {
            // Update
            ElectricityMeter::update($meterId, $houseId, [
                'name' => $name,
                'meter_number' => $meterNumber,
                'location' => $location,
                'power_va' => $powerVa,
            ]);
            $msg = "Meteran listrik '{$name}' berhasil diperbarui!";
        } else {
            // Create
            ElectricityMeter::create([
                'house_id' => $houseId,
                'name' => $name,
                'meter_number' => $meterNumber,
                'location' => $location,
                'power_va' => $powerVa,
            ]);
            $msg = "Meteran listrik '{$name}' baru berhasil ditambahkan!";
        }

        return Response::redirect('/electricity?success=' . urlencode($msg));
    }

    /**
     * Delete an electricity meter (Admin only).
     */
    public function deleteMeter(Request $request): Response
    {
        // 1. Admin Authorization
        if (!Auth::isAdmin()) {
            return Response::redirect('/electricity?error=Hanya Admin kontrakan yang berwenang menghapus meteran listrik.');
        }

        // 2. Verify CSRF Token
        if (!verify_csrf($request)) {
            return Response::redirect('/electricity?error=Token keamanan CSRF tidak valid. Silakan coba lagi.');
        }

        $houseId = Auth::houseId();
        $meterId = trim((string)$request->get('meter_id', ''));

        if (empty($meterId)) {
            return Response::redirect('/electricity?error=ID meteran tidak ditemukan.');
        }

        ElectricityMeter::delete($meterId, $houseId);

        return Response::redirect('/electricity?success=Meteran listrik berhasil dihapus!');
    }

    /**
     * Delete an electricity token record (Admin only).
     * Validates CSRF and admin privileges.
     */
    public function delete(Request $request): Response
    {
        // 1. Admin Authorization
        if (!Auth::isAdmin()) {
            return Response::redirect('/electricity?error=Hanya Admin kontrakan yang berwenang menghapus riwayat token listrik.');
        }

        // 2. Verify CSRF Token
        if (!verify_csrf($request)) {
            return Response::redirect('/electricity?error=Token keamanan CSRF tidak valid. Silakan coba lagi.');
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('id', '');

        if (empty($id)) {
            return Response::redirect('/electricity?error=ID token tidak ditemukan.');
        }

        ElectricityToken::delete($id, $houseId);

        return Response::redirect('/electricity?success=Catatan token listrik berhasil dihapus!');
    }

    /**
     * Export all electricity tokens to CSV.
     */
    public function exportTokens(Request $request): Response
    {
        $houseId = Auth::houseId();
        $meterId = (string)$request->get('meter_id', '');
        $tokens = ElectricityToken::getAllByHouse($houseId, !empty($meterId) ? $meterId : null);

        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal', 'Meteran Listrik', 'Nomor Meter PLN', 'Kode 20 Digit Token', 'Nominal (Rp)', 'kWh Didapat', 'Pembeli', 'Catatan']);

        foreach ($tokens as $t) {
            fputcsv($output, [
                $t['date'],
                $t['meter_name'] ?? 'Meteran PLN',
                $t['meter_number'],
                $t['token_code'],
                (int)$t['amount'],
                (float)$t['kwh'],
                $t['purchaser_name'] ?? 'Penghuni',
                $t['notes'] ?? '-'
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::download($csv, 'riwayat_token_pln_' . date('Ymd_His') . '.csv', 'text/csv; charset=utf-8');
    }
}
