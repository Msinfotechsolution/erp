<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'employee_id', 'attendance_date', 'status',
        'check_in', 'check_out', 'notes',
    ];

    protected $casts = [
        'attendance_date' => 'date:Y-m-d',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
