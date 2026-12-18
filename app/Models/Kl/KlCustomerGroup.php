<?php
namespace App\Models\Kl;

use App\Models\Concerns\DemoScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlCustomerGroup extends Model
{
    use DemoScoped;

    protected $fillable = ['name','is_demo'];
    protected $casts = ['is_demo'=>'boolean'];

    public function customers(): HasMany { return $this->hasMany(KlCustomer::class, 'group_id'); }
}
