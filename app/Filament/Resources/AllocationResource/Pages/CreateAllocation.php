<?php

namespace App\Filament\Resources\AllocationResource\Pages;

use App\Filament\Resources\AllocationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAllocation extends CreateRecord
{
    protected static string $resource = AllocationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['bulan_tahun'] = sprintf('%04d-%02d', $data['tahun'], $data['bulan']);
        return $data;
    }
}
