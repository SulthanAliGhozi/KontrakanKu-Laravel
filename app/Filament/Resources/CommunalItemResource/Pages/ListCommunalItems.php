<?php

namespace App\Filament\Resources\CommunalItemResource\Pages;

use App\Filament\Resources\CommunalItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCommunalItems extends ListRecords
{
    protected static string $resource = CommunalItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
