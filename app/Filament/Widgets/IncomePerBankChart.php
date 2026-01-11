<?php

namespace App\Filament\Widgets;

use App\Models\IncomeTransaction;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class IncomePerBankChart extends ChartWidget
{
    protected ?string $heading = 'Pemasukan per Bank';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = IncomeTransaction::select(
            'banks.name as bank_name',
            DB::raw('SUM(income_transactions.nilai) as total')
        )
            ->join('banks', 'income_transactions.bank_id', '=', 'banks.id')
            ->whereYear('income_transactions.tanggal', now()->year) // Filter tahun ini
            ->groupBy('banks.name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan per Bank',
                    'data' => $data->pluck('total')->toArray(),
                    'backgroundColor' => '#10b981',
                ],
            ],
            'labels' => $data->pluck('bank_name')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
