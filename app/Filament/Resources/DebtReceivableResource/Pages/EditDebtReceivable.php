<?php

namespace App\Filament\Resources\DebtReceivableResource\Pages;

use App\Filament\Resources\DebtReceivableResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDebtReceivable extends EditRecord
{
    protected static string $resource = DebtReceivableResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
