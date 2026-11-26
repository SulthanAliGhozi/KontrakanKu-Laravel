<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\User;
use App\Services\NetBalanceEngine;

class ResidentController
{
    /**
     * Return comprehensive JSON statistics and activity for a specific resident.
     * Accessible by ALL authenticated house members (both warga/member and admin).
     */
    public function apiStats(Request $request, array $params = []): Response
    {
        $uid = (string)($params['uid'] ?? ($request->get('uid') ?: ''));
        if (empty($uid)) {
            // Extract from URL if routed as /api/residents/{uid}
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
            $parts = explode('/', trim($uri, '/'));
            $uid = end($parts);
        }

        $houseId = Auth::houseId();
        $targetUser = Database::fetchOne(
            "SELECT u.id, u.uid, u.house_id, u.name, u.username, u.email, u.phone, u.role, u.is_active, 
                    u.avatar_url, u.qris_payload, u.qris_image, u.created_at, h.name as house_name, h.invite_code
             FROM users u
             LEFT JOIN houses h ON u.house_id = h.id
             WHERE u.uid = :uid AND u.house_id = :h
             LIMIT 1",
            ['uid' => $uid, 'h' => $houseId]
        );

        if (!$targetUser) {
            return Response::json(['success' => false, 'error' => 'Penghuni tidak ditemukan.'], 404);
        }

        $data = $this->gatherResidentData($targetUser, $houseId);
        return Response::json(['success' => true, 'data' => $data]);
    }

    /**
     * Standalone full page view for a resident profile & contribution history.
     * Accessible by ALL authenticated house members.
     */
    public function show(Request $request, array $params = []): Response
    {
        $uid = (string)($params['uid'] ?? ($request->get('uid') ?: ''));
        if (empty($uid)) {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
            $parts = explode('/', trim($uri, '/'));
            $uid = end($parts);
        }

        $houseId = Auth::houseId();
        $targetUser = Database::fetchOne(
            "SELECT u.id, u.uid, u.house_id, u.name, u.username, u.email, u.phone, u.role, u.is_active, 
                    u.avatar_url, u.qris_payload, u.qris_image, u.created_at, h.name as house_name, h.invite_code
             FROM users u
             LEFT JOIN houses h ON u.house_id = h.id
             WHERE u.uid = :uid AND u.house_id = :h
             LIMIT 1",
            ['uid' => $uid, 'h' => $houseId]
        );

        if (!$targetUser) {
            return Response::redirect('/?error=' . urlencode('Penghuni tidak ditemukan atau tidak berada di rumah yang sama.'));
        }

        $data = $this->gatherResidentData($targetUser, $houseId);

        return Response::html(View::render('residents/show', [
            'resident' => $data,
            'isMe' => ($targetUser['uid'] === Auth::uid()),
            'isAdmin' => Auth::isAdmin(),
        ]));
    }

    /**
     * Compile complete statistics: purchases breakdown (gas, galon, etc.), split bill records, chores & duties.
     */
    private function gatherResidentData(array $targetUser, string $houseId): array
    {
        $uid = $targetUser['uid'];

        // 1. Item-by-item breakdown of communal purchases (e.g. Gas LPG, Galon Air, Beras, dll.)
        $itemBreakdown = Database::fetchAll(
            "SELECT 
                n.id as need_id,
                n.name as need_name,
                n.icon as need_icon,
                n.category as need_category,
                n.color as need_color,
                n.unit as need_unit,
                COUNT(p.id) as buy_count,
                COALESCE(SUM(p.quantity), 0) as total_quantity,
                COALESCE(SUM(p.amount), 0) as total_amount,
                MAX(p.date) as last_buy_date
             FROM purchases p
             JOIN needs n ON p.need_id = n.id
             WHERE p.purchaser_id = :uid AND p.house_id = :h
             GROUP BY n.id, n.name, n.icon, n.category, n.color, n.unit
             ORDER BY buy_count DESC, total_amount DESC",
            ['uid' => $uid, 'h' => $houseId]
        );

        // Also fetch all house needs to show 0x items if not purchased yet
        $allHouseNeeds = Database::fetchAll(
            "SELECT id, name, icon, category, color, unit FROM needs WHERE house_id = :h ORDER BY name ASC",
            ['h' => $houseId]
        );

        $purchasedNeedIds = array_column($itemBreakdown, 'need_id');
        $completeItemStats = $itemBreakdown;
        foreach ($allHouseNeeds as $hn) {
            if (!in_array($hn['id'], $purchasedNeedIds, true)) {
                $completeItemStats[] = [
                    'need_id' => $hn['id'],
                    'need_name' => $hn['name'],
                    'need_icon' => $hn['icon'] ?: 'package',
                    'need_category' => $hn['category'] ?: 'Umum',
                    'need_color' => $hn['color'] ?: '#0284c7',
                    'need_unit' => $hn['unit'] ?: 'pcs',
                    'buy_count' => 0,
                    'total_quantity' => 0,
                    'total_amount' => 0,
                    'last_buy_date' => null,
                ];
            }
        }

        // 2. Recent purchases history (up to 20)
        $recentPurchases = Database::fetchAll(
            "SELECT p.id, p.amount, p.quantity, p.unit, p.date, p.notes, p.receipt_image,
                    n.name as need_name, n.icon as need_icon, n.color as need_color
             FROM purchases p
             JOIN needs n ON p.need_id = n.id
             WHERE p.purchaser_id = :uid AND p.house_id = :h
             ORDER BY p.date DESC, p.created_at DESC
             LIMIT 20",
            ['uid' => $uid, 'h' => $houseId]
        );

        // 3. Communal shopping duties currently active for this user
        $rawActiveNeeds = Database::fetchAll(
            "SELECT id, name, icon, category, color, status, expected_depleted_at, current_duty_member_ids
             FROM needs
             WHERE house_id = :h
             ORDER BY FIELD(status, 'EMPTY', 'LOW', 'AVAILABLE'), name ASC",
            ['h' => $houseId]
        );

        $activeDuties = [];
        foreach ($rawActiveNeeds as $an) {
            $dutyIds = json_decode((string)($an['current_duty_member_ids'] ?? '[]'), true) ?: [];
            if (in_array($uid, $dutyIds, true)) {
                $activeDuties[] = $an;
            }
        }

        // 4. Split bill expenses covered by this user (sebagai pembayar/ditalangi)
        $expensesCovered = Database::fetchAll(
            "SELECT id, title, amount, category, date, status, notes, receipt_image, participants
             FROM expenses
             WHERE payer_id = :uid AND house_id = :h
             ORDER BY date DESC, created_at DESC
             LIMIT 20",
            ['uid' => $uid, 'h' => $houseId]
        );

        // 5. Split bills where this user is a participant (tanggungan patungan)
        $allExpenses = Database::fetchAll(
            "SELECT e.*, u.name as payer_name 
             FROM expenses e 
             LEFT JOIN users u ON e.payer_id = u.uid 
             WHERE e.house_id = :h 
             ORDER BY e.date DESC",
            ['h' => $houseId]
        );

        $unpaidBills = [];
        $paidBills = [];
        foreach ($allExpenses as $exp) {
            $parts = json_decode((string)($exp['participants'] ?? '[]'), true) ?: [];
            foreach ($parts as $p) {
                $pMemberId = $p['memberId'] ?? ($p['userId'] ?? ($p['uid'] ?? ''));
                if ($pMemberId === $uid) {
                    $item = [
                        'expense_id' => $exp['id'],
                        'title' => $exp['title'],
                        'category' => $exp['category'],
                        'date' => $exp['date'],
                        'total_expense' => (int)$exp['amount'],
                        'payer_name' => $exp['payer_name'] ?: 'Penghuni',
                        'payer_id' => $exp['payer_id'],
                        'my_share' => (int)($p['amount'] ?? 0),
                        'is_paid' => (bool)($p['isPaid'] ?? ($p['is_paid'] ?? false)),
                        'paid_at' => $p['paidAt'] ?? ($p['paid_at'] ?? null),
                    ];
                    if ($item['is_paid']) {
                        $paidBills[] = $item;
                    } else {
                        // Skip if user was the payer themselves
                        if ($exp['payer_id'] !== $uid) {
                            $unpaidBills[] = $item;
                        }
                    }
                }
            }
        }

        // 6. Confirmed settlements paid & received
        $settlementsPaid = Database::fetchAll(
            "SELECT s.*, u.name as creditor_name 
             FROM settlements s 
             LEFT JOIN users u ON s.creditor_id = u.uid 
             WHERE s.debtor_id = :uid AND s.house_id = :h 
             ORDER BY s.created_at DESC LIMIT 15",
            ['uid' => $uid, 'h' => $houseId]
        );

        $settlementsReceived = Database::fetchAll(
            "SELECT s.*, u.name as debtor_name 
             FROM settlements s 
             LEFT JOIN users u ON s.debtor_id = u.uid 
             WHERE s.creditor_id = :uid AND s.house_id = :h 
             ORDER BY s.created_at DESC LIMIT 15",
            ['uid' => $uid, 'h' => $houseId]
        );

        // 7. Net position calculation
        $allMembers = Database::fetchAll("SELECT uid FROM users WHERE house_id = :h", ['h' => $houseId]);
        $allMemberIds = array_column($allMembers, 'uid');
        $allSettlements = Database::fetchAll("SELECT * FROM settlements WHERE house_id = :h", ['h' => $houseId]);
        $netBalances = NetBalanceEngine::calculateNetBalances($allMemberIds, $allExpenses, $allSettlements);
        $myNet = 0;
        foreach ($netBalances as $nb) {
            if ($nb['memberId'] === $uid) {
                $myNet = $nb['netAmount'];
                break;
            }
        }

        // 8. Chores assigned to this user
        $daysIndo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $chores = Database::fetchAll(
            "SELECT c.* 
             FROM chores c 
             WHERE c.house_id = :h AND (c.assignee_id = :uid OR c.assignee_id IS NULL OR c.assignee_id = '') 
             ORDER BY c.day_of_week ASC, c.title ASC",
            ['h' => $houseId, 'uid' => $uid]
        );
        foreach ($chores as &$c) {
            $c['day_name'] = $daysIndo[(int)$c['day_of_week']] ?? 'Hari Tertentu';
        }

        // Aggregations
        $totalPurchased = array_sum(array_column($recentPurchases, 'amount'));
        $totalCovered = array_sum(array_column($expensesCovered, 'amount'));
        $totalUnpaidShare = array_sum(array_column($unpaidBills, 'my_share'));
        $totalPaidShare = array_sum(array_column($paidBills, 'my_share'));

        return [
            'user' => [
                'uid' => $targetUser['uid'],
                'name' => $targetUser['name'],
                'username' => $targetUser['username'],
                'email' => $targetUser['email'],
                'phone' => $targetUser['phone'],
                'role' => $targetUser['role'],
                'is_active' => (bool)$targetUser['is_active'],
                'qris_payload' => $targetUser['qris_payload'],
                'qris_image' => $targetUser['qris_image'],
                'has_qris' => !empty($targetUser['qris_payload']) || !empty($targetUser['qris_image']),
                'house_name' => $targetUser['house_name'] ?? 'Kontrakan Bersama',
                'joined_at' => date('d M Y', strtotime($targetUser['created_at'])),
            ],
            'summary' => [
                'purchase_count' => count($recentPurchases),
                'total_purchased' => (int)$totalPurchased,
                'items_bought_types' => count(array_filter($completeItemStats, fn($i) => $i['buy_count'] > 0)),
                'expenses_covered_count' => count($expensesCovered),
                'total_expenses_covered' => (int)$totalCovered,
                'unpaid_bills_count' => count($unpaidBills),
                'total_unpaid_bills' => (int)$totalUnpaidShare,
                'paid_bills_count' => count($paidBills),
                'total_paid_bills' => (int)$totalPaidShare,
                'net_balance' => (int)$myNet,
                'active_duty_count' => count($activeDuties),
                'chores_count' => count($chores),
            ],
            'item_breakdown' => $completeItemStats,
            'recent_purchases' => $recentPurchases,
            'active_duties' => $activeDuties,
            'expenses_covered' => $expensesCovered,
            'unpaid_bills' => $unpaidBills,
            'paid_bills' => $paidBills,
            'settlements_paid' => $settlementsPaid,
            'settlements_received' => $settlementsReceived,
            'chores' => $chores,
        ];
    }
}
