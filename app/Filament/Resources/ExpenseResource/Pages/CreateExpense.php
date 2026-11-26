<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Resources\ExpenseResource;
use App\Services\Financial\NetBalanceService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $participants = $data['participants'] ?? [];
        if (empty($participants)) {
            $participants = [$data['payer_user_id']];
        }

        /** @var NetBalanceService $service */
        $service = app(NetBalanceService::class);

        return $service->recordExpense(
            clusterId: (int) $data['cluster_id'],
            payerUserId: (int) $data['payer_user_id'],
            totalAmount: (int) round($data['total_amount']),
            description: (string) $data['description'],
            participantUserIds: $participants,
            communalItemId: !empty($data['communal_item_id']) ? (int) $data['communal_item_id'] : null,
            category: $data['category'] ?? 'general',
            notes: $data['notes'] ?? null
        );
    }
}
