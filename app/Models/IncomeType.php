<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomeType extends Model
{
    protected $fillable = ['name', 'is_initial_balance'];

    protected $casts = [
        'is_initial_balance' => 'boolean',
    ];

    public function incomeTransactions(): HasMany
    {
        return $this->hasMany(IncomeTransaction::class);
    }
}
