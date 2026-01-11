<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    protected $fillable = [
        'tanggal',
        'bulan',
        'tahun',
        'bulan_tahun',
        'from_bank_id',
        'to_cash_bank_id',
        'nilai',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if ($model->tanggal) {
                $model->bulan = $model->tanggal->month;
                $model->tahun = $model->tanggal->year;
                $model->bulan_tahun = $model->tanggal->format('Y-m');
            }

            // Check Source Bank Balance
            $bank = \App\Models\Bank::find($model->from_bank_id);
            if ($bank && $bank->getCurrentBalance() < $model->nilai) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nilai' => 'Saldo bank asal tidak mencukupi! Saldo saat ini: Rp ' . number_format($bank->getCurrentBalance(), 0, ',', '.') . '. Nominal Transfer: Rp ' . number_format($model->nilai, 0, ',', '.'),
                ]);
            }

            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function ($model) {
            // Check Balance on Update
            if ($model->isDirty('nilai') || $model->isDirty('from_bank_id')) {
                $bank = \App\Models\Bank::find($model->from_bank_id);

                $currentBalance = $bank->getCurrentBalance();

                if (!$model->isDirty('from_bank_id')) {
                    $availableBalance = $currentBalance + $model->getOriginal('nilai');
                } else {
                    $availableBalance = $currentBalance;
                }

                if ($availableBalance < $model->nilai) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nilai' => 'Saldo bank asal tidak mencukupi untuk perubahan ini! Saldo tersedia: Rp ' . number_format($availableBalance, 0, ',', '.') . '. Nominal Baru: Rp ' . number_format($model->nilai, 0, ',', '.'),
                    ]);
                }
            }
        });

        static::created(function ($model) {
            $category = \App\Models\Category::firstOrCreate(
                ['name' => 'Tarik Tunai'],
                ['color' => '#f59e0b', 'icon' => 'heroicon-m-banknotes']
            );
            \App\Models\ExpenseTransaction::create([
                'category_id' => $category->id,
                'bank_id' => $model->from_bank_id,
                'tanggal' => $model->tanggal,
                'nilai' => $model->nilai,
                'uraian' => 'Tarik Tunai (Ref: CM-' . $model->id . ')' . ($model->keterangan ? ' - ' . $model->keterangan : ''),
                'created_by' => $model->created_by,
            ]);
        });

        static::updated(function ($model) {
            $refString = '(Ref: CM-' . $model->id . ')';

            // 1. Update Expense
            $expense = \App\Models\ExpenseTransaction::where('uraian', 'LIKE', '%' . $refString . '%')->first();
            if ($expense) {
                $expense->update([
                    'bank_id' => $model->from_bank_id,
                    'tanggal' => $model->tanggal,
                    'nilai' => $model->nilai,
                    'uraian' => 'Tarik Tunai ' . $refString . ($model->keterangan ? ' - ' . $model->keterangan : ''),
                ]);
            }

            // 2. Update Income (that was auto-created by Expense)
            $income = \App\Models\IncomeTransaction::where('keterangan', 'LIKE', '%' . $refString . '%')->first();
            if ($income) {
                $income->update([
                    'bank_id' => $model->to_cash_bank_id,
                    'tanggal' => $model->tanggal,
                    'nilai' => $model->nilai,
                    'keterangan' => 'Otomatis dari Tarik Tunai: Tarik Tunai ' . $refString . ($model->keterangan ? ' - ' . $model->keterangan : ''),
                ]);
            }
        });

        static::deleted(function ($model) {
            $refString = '(Ref: CM-' . $model->id . ')';
            \App\Models\ExpenseTransaction::where('uraian', 'LIKE', '%' . $refString . '%')->delete();
            \App\Models\IncomeTransaction::where('keterangan', 'LIKE', '%' . $refString . '%')->delete();
        });
    }

    public function fromBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'from_bank_id');
    }

    public function toCashBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'to_cash_bank_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
