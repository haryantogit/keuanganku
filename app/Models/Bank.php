<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bank extends Model
{
    protected $fillable = ['name', 'is_cash'];

    protected $casts = [
        'is_cash' => 'boolean',
    ];

    public function incomeTransactions(): HasMany
    {
        return $this->hasMany(IncomeTransaction::class);
    }

    public function expenseTransactions(): HasMany
    {
        return $this->hasMany(ExpenseTransaction::class);
    }

    public function cashMovementsFrom(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'from_bank_id');
    }

    public function cashMovementsTo(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'to_cash_bank_id');
    }

    public function debtReceivables(): HasMany
    {
        return $this->hasMany(DebtReceivable::class);
    }

    /**
     * Calculate current balance for this bank
     */
    public function getCurrentBalance(?string $bulanTahun = null): float
    {
        $incomeQuery = $this->incomeTransactions();
        $expenseQuery = $this->expenseTransactions();
        $cashOutQuery = $this->cashMovementsFrom();
        $cashInQuery = $this->cashMovementsTo();

        if ($bulanTahun) {
            $incomeQuery->where('bulan_tahun', '<=', $bulanTahun);
            $expenseQuery->where('bulan_tahun', '<=', $bulanTahun);
            $cashOutQuery->where('bulan_tahun', '<=', $bulanTahun);
            $cashInQuery->where('bulan_tahun', '<=', $bulanTahun);
        }

        $income = $incomeQuery->sum('nilai');
        $expense = $expenseQuery->sum('nilai');
        // $cashOut = $cashOutQuery->sum('nilai');
        // $cashIn = $cashInQuery->sum('nilai');

        // Note: CashMovements are now converted to Expense/Income transactions automatically.
        // So we exclude them from balance calculation to avoid double counting.

        return $income - $expense; // - $cashOut + $cashIn;
    }
}
