<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountTransaction extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'account_id', 'txn_date', 'txn_type', 'category',
        'reference_no', 'payment_mode', 'description', 'amount', 'created_by',
    ];

    protected $casts = [
        'txn_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
