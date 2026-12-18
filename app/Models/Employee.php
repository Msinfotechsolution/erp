<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'employee_code', 'name', 'designation', 'department',
        'phone', 'email', 'join_date', 'salary', 'status',
    ];

    protected $casts = [
        'join_date' => 'date:Y-m-d',
        'salary' => 'decimal:2',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
