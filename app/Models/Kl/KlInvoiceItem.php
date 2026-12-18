<?php
namespace App\Models\Kl;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlInvoiceItem extends Model
{
    protected $fillable = ['invoice_id','parameter_id','name','unit','hsn_code','rate','qty','amount','display_order'];
    protected $casts = ['rate'=>'decimal:2','qty'=>'integer','amount'=>'decimal:2'];

    public function invoice(): BelongsTo { return $this->belongsTo(KlInvoice::class, 'invoice_id'); }
    public function parameter(): BelongsTo { return $this->belongsTo(KlParameter::class, 'parameter_id')->withTrashed(); }
}
