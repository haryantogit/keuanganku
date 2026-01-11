<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DebtReceivable extends Model
{
    protected $fillable = [
        'type',
        'nama',
        'tanggal',
        'bulan',
        'tahun',
        'bulan_tahun',
        'bank_id',
        'nilai_total',
        'sudah_bayar',
        'sisa',
        'keterangan',
        'status',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai_total' => 'decimal:2',
        'sudah_bayar' => 'decimal:2',
        'sisa' => 'decimal:2',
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

            if (!isset($model->sisa)) {
                $model->sisa = $model->nilai_total;
            }

            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }

            // Check Balance for Piutang (Money Out)
            if ($model->type === 'piutang') {
                $bank = \App\Models\Bank::find($model->bank_id);
                if ($bank && $bank->getCurrentBalance() < $model->nilai_total) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nilai_total' => 'Saldo bank tidak mencukupi untuk memberikan piutang! Saldo saat ini: Rp ' . number_format($bank->getCurrentBalance(), 0, ',', '.') . '. Nominal: Rp ' . number_format($model->nilai_total, 0, ',', '.'),
                    ]);
                }
            }
        });

        static::created(function ($model) {
            if ($model->type === 'piutang') {
                // Piutang = Pengeluaran (Uang Keluar)
                $category = \App\Models\Category::firstOrCreate(
                    ['name' => 'Pemberian Piutang'],
                    ['color' => '#ef4444', 'icon' => 'heroicon-m-banknotes'] // Red
                );

                \App\Models\ExpenseTransaction::create([
                    'category_id' => $category->id,
                    'bank_id' => $model->bank_id,
                    'tanggal' => $model->tanggal,
                    'nilai' => $model->nilai_total,
                    'uraian' => 'Pemberian Piutang: ' . $model->nama . ' (Ref: DR-' . $model->id . ')' . ($model->keterangan ? ' - ' . $model->keterangan : ''),
                    'created_by' => $model->created_by,
                ]);
            }
        });

        static::updating(function ($model) {
            // Validate Balance on Update (Only for Piutang)
            if ($model->type === 'piutang' && ($model->isDirty('nilai_total') || $model->isDirty('bank_id'))) {
                $bank = \App\Models\Bank::find($model->bank_id);
                $currentBalance = $bank->getCurrentBalance();

                if (!$model->isDirty('bank_id')) {
                    $availableBalance = $currentBalance + $model->getOriginal('nilai_total');
                } else {
                    $availableBalance = $currentBalance;
                }

                if ($availableBalance < $model->nilai_total) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nilai_total' => 'Saldo bank tidak mencukupi untuk update piutang! Saldo tersedia: Rp ' . number_format($availableBalance, 0, ',', '.') . '. Nominal Baru: Rp ' . number_format($model->nilai_total, 0, ',', '.'),
                    ]);
                }
            }
        });

        static::updated(function ($model) {
            $refString = '(Ref: DR-' . $model->id . ')';

            // Sync Expense (for Piutang)
            if ($model->type === 'piutang') {
                $expense = \App\Models\ExpenseTransaction::where('uraian', 'LIKE', '%' . $refString . '%')->first();
                if ($expense) {
                    $expense->update([
                        'bank_id' => $model->bank_id,
                        'tanggal' => $model->tanggal,
                        'nilai' => $model->nilai_total,
                        'uraian' => 'Pemberian Piutang: ' . $model->nama . ' ' . $refString . ($model->keterangan ? ' - ' . $model->keterangan : ''),
                    ]);
                } else {
                    // Create if missing (e.g. status change or migration missed)
                    // ... Optional, keep simple for now.
                }
            }
        });

        static::deleted(function ($model) {
            $refString = '(Ref: DR-' . $model->id . ')';
            \App\Models\ExpenseTransaction::where('uraian', 'LIKE', '%' . $refString . '%')->delete();
        });
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Update payment status after payment is made
     */
    public function updatePaymentStatus(): void
    {
        $this->sudah_bayar = $this->payments()->sum('nilai_bayar');
        $this->sisa = $this->nilai_total - $this->sudah_bayar;
        $this->status = $this->sisa <= 0 ? 'lunas' : 'belum';
        $this->save();
    }
}
