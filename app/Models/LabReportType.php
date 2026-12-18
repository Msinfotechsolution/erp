<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabReportType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'code', 'name', 'sample_type', 'price', 'description', 'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function parameters()
    {
        return $this->hasMany(LabParameter::class, 'report_type_id')->orderBy('sort_order')->orderBy('id');
    }

    public function reports()
    {
        return $this->hasMany(LabReport::class, 'report_type_id');
    }
}
