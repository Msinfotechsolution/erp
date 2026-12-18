<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabParameter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'report_type_id', 'name', 'unit', 'normal_range', 'sort_order',
    ];

    public function reportType()
    {
        return $this->belongsTo(LabReportType::class, 'report_type_id');
    }
}
