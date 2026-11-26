<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Expense;
use App\Models\Need;
use App\Models\Purchase;
use App\Models\Settlement;
use App\Models\User;
use App\Services\NetBalanceEngine;

class DashboardController
{
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        if (!$houseId) {
            return Response::redirect('/login');
        }

        // 1. Get all needs and current duty holders
        $needs = Need::getAllByHouse($houseId);
        $members = User::getMembersByHouse($houseId);
        $memberMap = [];
        foreach ($members as $m) {
            $memberMap[$m['uid']] = $m['name'];
        }

        // 2. Calculate Kas Kontrakan (Wallet)
        $walletSql = "SELECT 
                        COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE -amount END), 0) as balance,
                        COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END), 0) as total_income,
                        COALESCE(SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END), 0) as total_expense
                      FROM wallet_transactions 
                      WHERE house_id = :house_id";
        $wallet = Database::fetchOne($walletSql, ['house_id' => $houseId]) ?: ['balance' => 0, 'total_income' => 0, 'total_expense' => 0];

        // 3. User specific pending debts & split bills (via NetBalanceEngine)
        $uid = Auth::uid();
        $expenses = Expense::getAllByHouse($houseId);
        $settlements = Settlement::getAllByHouse($houseId);

        $allMemberIds = array_column($members, 'uid');
        $netPositions = NetBalanceEngine::calculateNetBalances($allMemberIds, $expenses, $settlements);
        $myPosition = 0;
        foreach ($netPositions as $pos) {
            if ($pos['memberId'] === $uid) {
                $myPosition = (int)$pos['netAmount'];
                break;
            }
        }

        $myDebt = ($myPosition < 0) ? abs($myPosition) : 0;
        $myCredit = ($myPosition > 0) ? $myPosition : 0;

        // 3b. Find active unpaid split bills for current user
        $myUnpaidBills = [];
        foreach ($expenses as $exp) {
            if ($exp['payer_id'] === $uid) {
                continue;
            }
            foreach ($exp['participants'] as $p) {
                if ($p['memberId'] === $uid && empty($p['isPaid'])) {
                    $myUnpaidBills[] = [
                        'expense_id' => $exp['id'],
                        'title' => $exp['title'],
                        'category' => $exp['category'],
                        'payer_id' => $exp['payer_id'],
                        'payer_name' => $exp['payer_name'],
                        'amount' => (int)$p['amount'],
                        'date' => $exp['date'],
                    ];
                    break;
                }
            }
        }

        // 4. Recent Purchases
        $recentPurchases = Purchase::getRecentByHouse($houseId, 5);

        // 5. Upcoming Agendas
        $today = date('Y-m-d');
        $agendaSql = "SELECT * FROM calendar_events 
                      WHERE house_id = :house_id AND date >= :today 
                      ORDER BY date ASC LIMIT 4";
        $upcomingAgendas = Database::fetchAll($agendaSql, ['house_id' => $houseId, 'today' => $today]);

        // 6. Open Maintenance count
        $mntCount = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM maintenance_tasks WHERE house_id = :house_id AND status != 'RESOLVED'", ['house_id' => $houseId])['cnt'] ?? 0);

        return Response::html(View::render('dashboard/index', [
            'needs' => $needs,
            'members' => $members,
            'memberMap' => $memberMap,
            'wallet' => $wallet,
            'myDebt' => $myDebt,
            'myCredit' => $myCredit,
            'myUnpaidBills' => $myUnpaidBills,
            'recentPurchases' => $recentPurchases,
            'upcomingAgendas' => $upcomingAgendas,
            'mntCount' => $mntCount,
            'user' => Auth::user(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }
}
