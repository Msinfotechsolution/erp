<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\Timesheet;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->scopeCompany(Project::query());

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('manager_name', 'like', "%{$term}%");
            });
        }

        $projects = $query->orderByDesc('id')->get()->map(function ($p) {
            return $this->projectPayload($p);
        });

        $tasks = $this->scopeCompany(ProjectTask::query())
            ->with('project:id,name')
            ->orderByRaw("CASE WHEN status = 'done' THEN 1 ELSE 0 END")
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->get();

        $timesheets = $this->scopeCompany(Timesheet::query())
            ->with(['project:id,name', 'task:id,title', 'employee:id,name'])
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'projects' => $projects,
                'tasks' => $tasks,
                'timesheets' => $timesheets,
            ],
        ]);
    }

    public function summary()
    {
        $today = Carbon::today()->toDateString();
        $projects = $this->scopeCompany(Project::query())->get();
        $tasks = $this->scopeCompany(ProjectTask::query())->get();
        $timesheets = $this->scopeCompany(Timesheet::query());

        return response()->json([
            'success' => true,
            'data' => [
                'total_projects' => $projects->count(),
                'active_projects' => $projects->where('status', 'active')->count(),
                'completed_projects' => $projects->where('status', 'completed')->count(),
                'allocated_hours' => round((float) $projects->sum('allocated_hours'), 2),
                'logged_hours' => round((float) (clone $timesheets)->sum('hours'), 2),
                'today_hours' => round((float) (clone $timesheets)->whereDate('work_date', $today)->sum('hours'), 2),
                'pending_tasks' => $tasks->where('status', '!=', 'done')->count(),
                'done_tasks' => $tasks->where('status', 'done')->count(),
                'overdue_tasks' => $tasks->where('status', '!=', 'done')
                    ->filter(fn ($t) => $t->deadline && $t->deadline->toDateString() < $today)
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProject($request);
        $data['company_id'] = $this->activeCompanyId();
        $project = Project::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Project created',
            'data' => $this->projectPayload($project),
        ], 201);
    }

    public function update(Request $request, Project $project)
    {
        $this->guardCompanyOwnership($project);
        $project->update($this->validateProject($request, true));

        return response()->json([
            'success' => true,
            'message' => 'Project updated',
            'data' => $this->projectPayload($project->fresh()),
        ]);
    }

    public function destroy(Project $project)
    {
        $this->guardCompanyOwnership($project);
        Timesheet::where('project_id', $project->id)->delete();
        ProjectTask::where('project_id', $project->id)->delete();
        $project->delete();

        return response()->json(['success' => true, 'message' => 'Project deleted']);
    }

    // ---------- Tasks ----------

    public function storeTask(Request $request)
    {
        $data = $this->validateTask($request);
        $data['company_id'] = $this->activeCompanyId();
        $data['spent_hours'] = 0;
        $task = ProjectTask::create($data);

        return response()->json(['success' => true, 'message' => 'Task created', 'data' => $task->load('project:id,name')], 201);
    }

    public function updateTask(Request $request, ProjectTask $task)
    {
        $this->guardCompanyOwnership($task);
        $task->update($this->validateTask($request, true));

        return response()->json(['success' => true, 'message' => 'Task updated', 'data' => $this->taskPayload($task->fresh())]);
    }

    public function destroyTask(ProjectTask $task)
    {
        $this->guardCompanyOwnership($task);
        Timesheet::where('task_id', $task->id)->delete();
        $task->delete();

        return response()->json(['success' => true, 'message' => 'Task deleted']);
    }

    // ---------- Timesheets ----------

    public function storeTimesheet(Request $request)
    {
        $data = $this->validateTimesheet($request);
        $data['company_id'] = $this->activeCompanyId();
        $ts = Timesheet::create($data);
        $this->recalculateTaskHours($ts->task_id);

        return response()->json(['success' => true, 'message' => 'Hours logged', 'data' => $ts->load(['project:id,name', 'task:id,title', 'employee:id,name'])], 201);
    }

    public function updateTimesheet(Request $request, Timesheet $timesheet)
    {
        $this->guardCompanyOwnership($timesheet);
        $oldTask = $timesheet->task_id;
        $timesheet->update($this->validateTimesheet($request, true));
        $this->recalculateTaskHours($oldTask);
        $this->recalculateTaskHours($timesheet->task_id);

        return response()->json(['success' => true, 'message' => 'Timesheet updated', 'data' => $timesheet->fresh()->load(['project:id,name', 'task:id,title', 'employee:id,name'])]);
    }

    public function destroyTimesheet(Timesheet $timesheet)
    {
        $this->guardCompanyOwnership($timesheet);
        $taskId = $timesheet->task_id;
        $timesheet->delete();
        $this->recalculateTaskHours($taskId);

        return response()->json(['success' => true, 'message' => 'Timesheet deleted']);
    }

    // ---------- Helpers ----------

    private function validateProject(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => $partial ? 'sometimes|required|string|max:180' : 'required|string|max:180',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'allocated_hours' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,on_hold,completed',
            'priority' => 'nullable|in:low,medium,high',
            'manager_name' => 'nullable|string|max:150',
        ]);
    }

    private function validateTask(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'project_id' => $partial ? 'sometimes|required|exists:erp_projects,id' : 'required|exists:erp_projects,id',
            'title' => $partial ? 'sometimes|required|string|max:180' : 'required|string|max:180',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|string|max:150',
            'priority' => 'nullable|in:low,medium,high',
            'status' => 'nullable|in:todo,in_progress,review,done',
            'deadline' => 'nullable|date',
            'allocated_hours' => 'nullable|numeric|min:0',
        ]);
    }

    private function validateTimesheet(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'project_id' => $partial ? 'sometimes|required|exists:erp_projects,id' : 'required|exists:erp_projects,id',
            'task_id' => 'nullable|exists:erp_project_tasks,id',
            'employee_id' => 'nullable|exists:employees,id',
            'work_date' => ($partial ? 'sometimes|required' : 'required') . '|date',
            'hours' => ($partial ? 'sometimes|required' : 'required') . '|numeric|min:0.1|max:24',
            'description' => 'nullable|string|max:500',
        ]);
    }

    private function recalculateTaskHours(?int $taskId): void
    {
        if (! $taskId) {
            return;
        }
        $task = ProjectTask::find($taskId);
        if (! $task) {
            return;
        }
        $spent = (float) Timesheet::where('task_id', $task->id)->sum('hours');
        $task->update(['spent_hours' => round($spent, 2)]);
    }

    private function projectPayload(Project $project): array
    {
        $tasks = ProjectTask::where('project_id', $project->id)->orderBy('id')->get();
        $spent = (float) Timesheet::where('project_id', $project->id)->sum('hours');
        $allocated = (float) $project->allocated_hours;
        $progress = $allocated > 0 ? min(100, round(($spent / $allocated) * 100)) : 0;
        $done = $tasks->where('status', 'done')->count();

        return array_merge($project->toArray(), [
            'tasks' => $tasks->values(),
            'tasks_count' => $tasks->count(),
            'done_tasks' => $done,
            'spent_hours' => round($spent, 2),
            'progress' => $progress,
        ]);
    }

    private function taskPayload(ProjectTask $task): array
    {
        return $task->load('project:id,name')->toArray();
    }
}
