<?php

namespace App\Filament\Resources\CommunalItemResource\Pages;

use App\Filament\Resources\CommunalItemResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCommunalItem extends EditRecord
{
    protected static string $resource = CommunalItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
