<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommunalItemResource\Pages;
use App\Models\CommunalItem;
use App\Models\User;
use App\Services\Logistics\TurnQueueService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CommunalItemResource extends Resource
{
    protected static ?string $model = CommunalItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->isBendahara();
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->isBendahara();
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->isBendahara();
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->isBendahara();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('cluster_id')
                    ->relationship('cluster', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('default_cost')
                    ->numeric()
                    ->prefix('Rp')
                    ->required()
                    ->default(0),
                Forms\Components\Toggle::make('is_depleted')
                    ->label('Is Depleted')
                    ->default(false),
                Forms\Components\Select::make('current_buyer_id')
                    ->relationship('currentBuyer', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('cluster.name')
                    ->label('Cluster')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('default_cost')
                    ->label('Default Cost')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_depleted')
                    ->boolean()
                    ->label('Depleted')
                    ->sortable(),
                Tables\Columns\TextColumn::make('currentBuyer.name')
                    ->label('Current Buyer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_depleted')
                    ->label('Depleted Status'),
            ])
            ->actions([
                Tables\Actions\Action::make('markDepleted')
                    ->label('Tandai Habis')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CommunalItem $record) => ! $record->is_depleted)
                    ->action(function (CommunalItem $record) {
                        /** @var TurnQueueService $queueService */
                        $queueService = app(TurnQueueService::class);
                        $queueService->markDepleted($record->id);

                        Notification::make()
                            ->title('Status Diperbarui')
                            ->body("Barang {$record->name} telah ditandai habis.")
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommunalItems::route('/'),
            'create' => Pages\CreateCommunalItem::route('/create'),
            'edit' => Pages\EditCommunalItem::route('/{record}/edit'),
        ];
    }
}
