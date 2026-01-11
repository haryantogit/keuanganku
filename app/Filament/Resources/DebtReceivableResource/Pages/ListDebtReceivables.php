<?php

namespace App\Filament\Resources\DebtReceivableResource\Pages;

use App\Filament\Resources\DebtReceivableResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDebtReceivables extends ListRecords
{
    protected static string $resource = DebtReceivableResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
