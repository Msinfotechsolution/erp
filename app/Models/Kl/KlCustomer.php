<?php
namespace App\Models\Kl;
use App\Models\Concerns\DemoScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlCustomer extends Model
{
    use DemoScoped;

    protected $fillable = ['name','company_name','contact_person','phone','email','address','gstin','city','state','notes','is_active','group_id','is_demo'];
    protected $casts = ['is_active'=>'boolean','is_demo'=>'boolean'];

    public function reports(): HasMany { return $this->hasMany(KlReport::class, 'customer_id'); }
    public function invoices(): HasMany { return $this->hasMany(KlInvoice::class, 'customer_id'); }
    public function group(): BelongsTo { return $this->belongsTo(KlCustomerGroup::class, 'group_id'); }
}
