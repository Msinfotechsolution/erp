<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    protected $table = 'erp_project_tasks';

    protected $fillable = [
        'company_id', 'project_id', 'title', 'description', 'assigned_to',
        'priority', 'status', 'deadline', 'allocated_hours', 'spent_hours',
    ];

    protected $casts = [
        'deadline' => 'date:Y-m-d',
        'allocated_hours' => 'decimal:2',
        'spent_hours' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function timesheets()
    {
        return $this->hasMany(Timesheet::class, 'task_id');
    }
}
