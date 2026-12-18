<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'branch_id', 'report_no', 'patient_name', 'patient_phone', 'patient_age',
        'patient_gender', 'doctor_name', 'report_type_id', 'sample_type', 'collected_at',
        'reported_at', 'status', 'total_amount', 'notes',
    ];

    protected $casts = [
        'collected_at' => 'date:Y-m-d',
        'reported_at' => 'date:Y-m-d',
        'total_amount' => 'decimal:2',
    ];

    public function reportType()
    {
        return $this->belongsTo(LabReportType::class, 'report_type_id');
    }

    public function results()
    {
        return $this->hasMany(LabReportResult::class, 'lab_report_id')->orderBy('sort_order')->orderBy('id');
    }
}
