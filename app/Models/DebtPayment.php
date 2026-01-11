<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebtPayment extends Model
{
    protected $fillable = [
        'debt_receivable_id',
        'tanggal',
        'bank_id',
        'nilai_bayar',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai_bayar' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }

            // Check Balance for Debt Payment
            $debtReceivable = $model->debtReceivable ?? \App\Models\DebtReceivable::find($model->debt_receivable_id);
            if ($debtReceivable && $debtReceivable->type === 'hutang') {
                $bank = \App\Models\Bank::find($model->bank_id);
                if ($bank && $bank->getCurrentBalance() < $model->nilai_bayar) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nilai_bayar' => 'Saldo bank tidak mencukupi untuk bayar hutang! Sisa saldo: Rp ' . number_format($bank->getCurrentBalance(), 0, ',', '.'),
                    ]);
                }
            }
        });

        static::created(function ($model) {
            // Update parent debt/receivable status
            $model->debtReceivable->updatePaymentStatus();

            // Auto-create Transaction (Expense/Income) to sync Bank Balance
            $parent = $model->debtReceivable;

            if ($parent->type === 'hutang') {
                // Bayar Hutang = Pengeluaran
                $category = Category::firstOrCreate(
                    ['name' => 'Bayar Hutang'],
                    ['color' => '#f43f5e', 'icon' => 'heroicon-m-banknotes']
                );

                ExpenseTransaction::create([
                    'category_id' => $category->id,
                    'bank_id' => $model->bank_id,
                    'tanggal' => $model->tanggal,
                    'nilai' => $model->nilai_bayar,
                    'uraian' => 'Cicilan Hutang: ' . $parent->nama . ($model->keterangan ? ' (' . $model->keterangan . ')' : ''),
                    'created_by' => $model->created_by,
                ]);
            } else {
                // Piutang Dibayar = Pemasukan
                $incomeType = IncomeType::firstOrCreate(['name' => 'Piutang Dibayar']);

                IncomeTransaction::create([
                    'income_type_id' => $incomeType->id,
                    'bank_id' => $model->bank_id,
                    'tanggal' => $model->tanggal,
                    'nilai' => $model->nilai_bayar,
                    'keterangan' => 'Terima Piutang: ' . $parent->nama . ($model->keterangan ? ' (' . $model->keterangan . ')' : ''),
                    'created_by' => $model->created_by,
                ]);
            }
        });

        static::updating(function ($model) {
            // Check Balance on Update (Only for Hutang)
            if ($model->isDirty('nilai_bayar') || $model->isDirty('bank_id')) {
                $debtReceivable = $model->debtReceivable ?? \App\Models\DebtReceivable::find($model->debt_receivable_id);

                if ($debtReceivable && $debtReceivable->type === 'hutang') {
                    $bank = \App\Models\Bank::find($model->bank_id);
                    $currentBalance = $bank->getCurrentBalance();

                    if (!$model->isDirty('bank_id')) {
                        $availableBalance = $currentBalance + $model->getOriginal('nilai_bayar');
                    } else {
                        $availableBalance = $currentBalance;
                    }

                    if ($availableBalance < $model->nilai_bayar) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'nilai_bayar' => 'Saldo bank tidak mencukupi untuk update cicilan! Saldo tersedia: Rp ' . number_format($availableBalance, 0, ',', '.') . '. Nominal Baru: Rp ' . number_format($model->nilai_bayar, 0, ',', '.'),
                        ]);
                    }
                }
            }
        });

        static::updated(function ($model) {
            $model->debtReceivable->updatePaymentStatus();
        });

        static::deleted(function ($model) {
            $model->debtReceivable->updatePaymentStatus();
        });
    }

    public function debtReceivable(): BelongsTo
    {
        return $this->belongsTo(DebtReceivable::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
