<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\IncomeTransaction;
use App\Models\ExpenseTransaction;
use App\Models\CashMovement;

class BalanceService
{
    /**
     * Get bank balance up to specific month-year
     */
    public function getBankBalance(int $bankId, ?string $bulanTahun = null): float
    {
        $bank = Bank::findOrFail($bankId);
        return $bank->getCurrentBalance($bulanTahun);
    }

    /**
     * Get cash balance for specific month
     */
    public function getCashBalance(string $bulanTahun): float
    {
        $cashBank = Bank::where('is_cash', true)->first();

        if (!$cashBank) {
            return 0;
        }

        return $cashBank->getCurrentBalance($bulanTahun);
    }

    /**
     * Get monthly savings (income - expense)
     */
    public function getMonthlySavings(string $bulanTahun): float
    {
        $income = IncomeTransaction::where('bulan_tahun', $bulanTahun)->sum('nilai');
        $expense = ExpenseTransaction::where('bulan_tahun', $bulanTahun)->sum('nilai');

        return $income - $expense;
    }

    /**
     * Get total income for specific month
     */
    public function getMonthlyIncome(string $bulanTahun): float
    {
        return IncomeTransaction::where('bulan_tahun', $bulanTahun)->sum('nilai');
    }

    /**
     * Get total expense for specific month
     */
    public function getMonthlyExpense(string $bulanTahun): float
    {
        return ExpenseTransaction::where('bulan_tahun', $bulanTahun)->sum('nilai');
    }

    /**
     * Get income breakdown by bank for specific month
     */
    public function getIncomeByBank(string $bulanTahun): array
    {
        return IncomeTransaction::where('bulan_tahun', $bulanTahun)
            ->selectRaw('bank_id, SUM(nilai) as total')
            ->groupBy('bank_id')
            ->with('bank')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->bank->name => (float) $item->total];
            })
            ->toArray();
    }

    /**
     * Get expense breakdown by category for specific month
     */
    public function getExpenseByCategory(string $bulanTahun): array
    {
        return ExpenseTransaction::where('bulan_tahun', $bulanTahun)
            ->selectRaw('category_id, SUM(nilai) as total')
            ->groupBy('category_id')
            ->with('category')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->category->name => (float) $item->total];
            })
            ->toArray();
    }

    /**
     * Get all bank balances
     */
    public function getAllBankBalances(?string $bulanTahun = null): array
    {
        return Bank::all()->mapWithKeys(function ($bank) use ($bulanTahun) {
            return [$bank->name => $bank->getCurrentBalance($bulanTahun)];
        })->toArray();
    }
}
