<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomeTransaction extends Model
{
    protected $fillable = [
        'income_type_id',
        'bank_id',
        'tanggal',
        'bulan',
        'tahun',
        'bulan_tahun',
        'keterangan',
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

            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function incomeType(): BelongsTo
    {
        return $this->belongsTo(IncomeType::class);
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
