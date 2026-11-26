<?php

namespace App\Filament\Resources\SettlementResource\Pages;

use App\Events\OnSettleUpTriggered;
use App\Filament\Resources\SettlementResource;
use App\Models\Cluster;
use App\Services\Financial\DebtSimplifier;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSettlements extends ListRecords
{
    protected static string $resource = SettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('triggerSettleUp')
                ->label('Trigger Settle-Up')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('cluster_id')
                        ->label('Cluster')
                        ->options(Cluster::pluck('name', 'id'))
                        ->required()
                        ->searchable(),
                ])
                ->action(function (array $data) {
                    $clusterId = (int) $data['cluster_id'];
                    $cluster = Cluster::findOrFail($clusterId);

                    /** @var DebtSimplifier $simplifier */
                    $simplifier = app(DebtSimplifier::class);
                    $settlements = $simplifier->generateSettlements($clusterId);

                    event(new OnSettleUpTriggered($cluster, $settlements));

                    Notification::make()
                        ->title('Settle-Up Simplification Complete')
                        ->body("Generated {$settlements->count()} simplified settlement transfer(s).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
