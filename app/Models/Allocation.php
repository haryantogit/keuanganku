<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Allocation extends Model
{
    protected $fillable = [
        'category_id',
        'bulan',
        'tahun',
        'bulan_tahun',
        'persen',
        'alokasi_nominal',
        'penggunaan_nominal',
        'sisa',
        'created_by',
    ];

    protected $casts = [
        'persen' => 'decimal:2',
        'alokasi_nominal' => 'decimal:2',
        'penggunaan_nominal' => 'decimal:2',
        'sisa' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->created_by) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Calculate allocation nominal based on total income and percentage
     */
    public function calculateAllocation(float $totalIncome): void
    {
        $this->alokasi_nominal = ($totalIncome * $this->persen) / 100;
        $this->save();
    }

    /**
     * Update usage based on expenses in this category
     */
    public function updateUsage(): void
    {
        $this->penggunaan_nominal = ExpenseTransaction::where('category_id', $this->category_id)
            ->where('bulan_tahun', $this->bulan_tahun)
            ->sum('nilai');

        $this->sisa = $this->alokasi_nominal - $this->penggunaan_nominal;
        $this->save();
    }
}
