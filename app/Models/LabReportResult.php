<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabReportResult extends Model
{
    protected $fillable = [
        'lab_report_id', 'parameter_name', 'value', 'unit', 'normal_range', 'sort_order',
    ];
}
