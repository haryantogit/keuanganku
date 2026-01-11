<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class ExpenseChart extends ChartWidget
{
    protected ?string $heading = 'Grafik Pengeluaran';
    protected static ?int $sort = 1;

    protected function getData(): array
    {
        $data = \App\Models\ExpenseTransaction::selectRaw('SUM(nilai) as total, DATE_FORMAT(tanggal, "%Y-%m") as month_year')
            ->whereYear('tanggal', now()->year)
            ->groupBy('month_year')
            ->orderBy('month_year')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Pengeluaran per Bulan',
                    'data' => $data->pluck('total')->toArray(),
                    'backgroundColor' => '#f87171',
                ],
            ],
            'labels' => $data->pluck('month_year')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
