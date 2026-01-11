<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class StatsOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $startDate = $this->filters['startDate'] ?? now()->startOfMonth();
        $endDate = $this->filters['endDate'] ?? now()->endOfMonth();

        // Global Stats
        $income = \App\Models\IncomeTransaction::whereBetween('tanggal', [$startDate, $endDate])->sum('nilai');
        $expense = \App\Models\ExpenseTransaction::whereBetween('tanggal', [$startDate, $endDate])->sum('nilai');
        $balance = $income - $expense;

        // Note: Total Balance implies ALL time, but user might want "Balance for period" (Surplus/Deficit).
        // Usually "Total Saldo" is absolute. But "Pemasukan Bulan Ini" implies period.
        // Let's change labels to reflect the period "Periode Ini".

        // Recalculate "Current Balance" (Absolute) vs "Period Balance" (Surplus/Deficit)
        // User request "filter report perbulan", so "Pemasukan" and "Pengeluaran" should respect filter.
        // "Total Saldo" usually means current money in hand (all time). 
        // I will keep Total Saldo as ALL TIME (or filter? usually filter applies to report metrics).
        // Let's make Total Saldo reflect the RESULT of the period (Income - Expense)? 
        // Or keep it absolute? The user screenshot shows "Total Uang Saat Ini". That sounds absolute.
        // But "Pemasukan Bulan Ini" should become "Pemasukan (Periode)".
        
        // I will keep Total Saldo as GLOBAL (All time) because it says "Saat Ini".
        $globalBalance = \App\Models\IncomeTransaction::sum('nilai') - \App\Models\ExpenseTransaction::sum('nilai');

        $stats = [
            Stat::make('Total Saldo (Saat Ini)', 'Rp ' . number_format($globalBalance, 0, ',', '.'))
                ->description('Total Uang Saat Ini')
                ->descriptionIcon('heroicon-m-wallet')
                ->color('success'),
            Stat::make('Pemasukan (Periode)', 'Rp ' . number_format($income, 0, ',', '.'))
                ->description('Total Pemasukan')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Pengeluaran (Periode)', 'Rp ' . number_format($expense, 0, ',', '.'))
                ->description('Total Pengeluaran')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
        ];

        // Per Bank Stats w/ Filter
        $banks = \App\Models\Bank::all();

        foreach ($banks as $bank) {
            $bankBalance = $bank->getCurrentBalance(); // Absolute

            $bankIncome = $bank->incomeTransactions()
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->sum('nilai');

            $bankExpense = $bank->expenseTransactions()
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->sum('nilai');

            $stats[] = Stat::make('Saldo ' . $bank->name, 'Rp ' . number_format($bankBalance, 0, ',', '.'))
                ->description('Saldo ' . $bank->name)
                ->descriptionIcon('heroicon-m-building-library')
                ->color('info');

            $stats[] = Stat::make('Masuk ' . $bank->name . ' (Periode)', 'Rp ' . number_format($bankIncome, 0, ',', '.'))
                ->description('Pemasukan ' . $bank->name)
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success');

            $stats[] = Stat::make('Keluar ' . $bank->name . ' (Periode)', 'Rp ' . number_format($bankExpense, 0, ',', '.'))
                ->description('Pengeluaran ' . $bank->name)
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger');
        }

        // Debt & Receivable Stats (Absolute)
        $receivable = \App\Models\DebtReceivable::where('type', 'piutang')->sum('sisa');
        $debt = \App\Models\DebtReceivable::where('type', 'hutang')->sum('sisa');

        $stats[] = Stat::make('Total Piutang (Saya)', 'Rp ' . number_format($receivable, 0, ',', '.'))
            ->description('Uang saya di orang lain')
            ->descriptionIcon('heroicon-m-banknotes')
            ->color('warning');

        $stats[] = Stat::make('Total Hutang (Saya)', 'Rp ' . number_format($debt, 0, ',', '.'))
            ->description('Uang orang di saya')
            ->descriptionIcon('heroicon-m-exclamation-circle')
            ->color('danger');

        return $stats;
    }
}
