<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseTransaction extends Model
{
    protected $fillable = [
        'tanggal',
        'bulan',
        'tahun',
        'bulan_tahun',
        'transaksi',
        'uraian',
        'category_id',
        'bank_id',
        'nilai',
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

            // Check Balance
            $bank = \App\Models\Bank::find($model->bank_id);
            if ($bank && $bank->getCurrentBalance() < $model->nilai) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nilai' => 'Saldo bank tidak mencukupi! Saldo saat ini: Rp ' . number_format($bank->getCurrentBalance(), 0, ',', '.') . '. Nominal Transaksi: Rp ' . number_format($model->nilai, 0, ',', '.'),
                ]);
            }

            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function ($model) {
            // Check Balance on Update
            if ($model->isDirty('nilai') || $model->isDirty('bank_id')) {
                $bank = \App\Models\Bank::find($model->bank_id);

                // Calculate Available Balance (Current Balance + Old Value of this transaction if same bank)
                $currentBalance = $bank->getCurrentBalance();

                // If bank didn't change, add back the original value to see "available funds"
                if (!$model->isDirty('bank_id')) {
                    $availableBalance = $currentBalance + $model->getOriginal('nilai');
                } else {
                    // If bank changed, just check the new bank's current balance
                    $availableBalance = $currentBalance;
                }

                if ($availableBalance < $model->nilai) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nilai' => 'Saldo bank tidak mencukupi untuk perubahan ini! Saldo tersedia: Rp ' . number_format($availableBalance, 0, ',', '.') . '. Nominal Baru: Rp ' . number_format($model->nilai, 0, ',', '.'),
                    ]);
                }
            }
        });

        static::created(function ($model) {
            $model->load('category');
            if ($model->category && $model->category->name === 'Tarik Tunai') {
                $cashBank = Bank::where('is_cash', true)->first();
                $incomeType = IncomeType::firstOrCreate(['name' => 'Tarik Tunai']);

                if ($cashBank) {
                    IncomeTransaction::create([
                        'income_type_id' => $incomeType->id,
                        'bank_id' => $cashBank->id,
                        'tanggal' => $model->tanggal,
                        'nilai' => $model->nilai,
                        'keterangan' => 'Otomatis dari Tarik Tunai: ' . $model->uraian,
                        'created_by' => $model->created_by,
                    ]);
                }
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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
