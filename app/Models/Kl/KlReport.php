<?php

namespace App\Models\Kl;

use App\Models\Concerns\DemoScoped;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlReport extends Model
{
    use SoftDeletes, DemoScoped;

    protected $fillable = [
        'report_no','report_type_id','sample_date','coa_date','party_name','customer_name','address',
        'sample_name','nature_of_sample','vehicle_no','bill_no','bags_tons','buyer','seller',
        'depositor_name','cid_no','si_no','lot_no',
        'remarks','notes','status','created_by','customer_id','is_demo'
    ];

    protected $casts = [
        'sample_date'=>'date',
        'coa_date'=>'date',
        'is_demo'=>'boolean',
    ];

    public function reportType(): BelongsTo
    {
        return $this->belongsTo(KlReportType::class, 'report_type_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(KlReportResult::class, 'report_id')->orderBy('display_order');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KlCustomer::class, 'customer_id');
    }
}
