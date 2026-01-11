<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\IncomeTransaction;
use App\Models\ExpenseTransaction;
use Illuminate\Support\Carbon;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
// use Illuminate\Support\Carbon; // Already imported above

class IncomeExpenseChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Grafik Pemasukan & Pengeluaran';
    protected static ?int $sort = 2; // Below StatsOverview

    protected function getData(): array
    {
        $startDate = $this->filters['startDate'] ?? now()->startOfMonth();
        $endDate = $this->filters['endDate'] ?? now()->endOfMonth();

        // 1. Get raw data grouped by Month-Year
        $incomes = IncomeTransaction::selectRaw('DATE_FORMAT(tanggal, "%Y-%m") as period, SUM(nilai) as total')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->pluck('total', 'period');

        $expenses = ExpenseTransaction::selectRaw('DATE_FORMAT(tanggal, "%Y-%m") as period, SUM(nilai) as total')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->pluck('total', 'period');

        // 2. Normalize periods (Union of all periods found)
        $allPeriods = $incomes->keys()->merge($expenses->keys())->unique()->sort();

        // If no data, show at least current month-year? Or empty?
        // Let's rely on data found. If empty, the chart is empty.

        $incomeData = [];
        $expenseData = [];
        $labels = [];

        foreach ($allPeriods as $period) {
            $incomeData[] = $incomes[$period] ?? 0;
            $expenseData[] = $expenses[$period] ?? 0;
            // Format label: "2024-01" -> "Jan 2024"
            $labels[] = Carbon::createFromFormat('Y-m', $period)->format('M Y');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => $incomeData,
                    'backgroundColor' => '#22c55e',
                    'borderColor' => '#22c55e',
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $expenseData,
                    'backgroundColor' => '#ef4444',
                    'borderColor' => '#ef4444',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
