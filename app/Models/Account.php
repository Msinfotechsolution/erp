<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'code', 'name', 'type', 'opening_balance', 'status',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
    ];

    protected $appends = ['balance'];

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function getBalanceAttribute(): float
    {
        $credit = (float) $this->transactions()->where('txn_type', 'credit')->sum('amount');
        $debit = (float) $this->transactions()->where('txn_type', 'debit')->sum('amount');

        return round((float) $this->opening_balance + $credit - $debit, 2);
    }
}
