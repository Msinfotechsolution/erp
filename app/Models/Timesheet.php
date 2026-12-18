<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Timesheet extends Model
{
    protected $table = 'erp_timesheets';

    protected $fillable = [
        'company_id', 'project_id', 'task_id', 'employee_id', 'work_date', 'hours', 'description',
    ];

    protected $casts = [
        'work_date' => 'date:Y-m-d',
        'hours' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function task()
    {
        return $this->belongsTo(ProjectTask::class, 'task_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
