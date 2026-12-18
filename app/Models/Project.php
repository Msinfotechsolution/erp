<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $table = 'erp_projects';

    protected $fillable = [
        'company_id', 'name', 'description', 'start_date', 'end_date',
        'allocated_hours', 'status', 'priority', 'manager_name',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'allocated_hours' => 'decimal:2',
    ];

    public function tasks()
    {
        return $this->hasMany(ProjectTask::class, 'project_id');
    }

    public function timesheets()
    {
        return $this->hasMany(Timesheet::class, 'project_id');
    }
}
