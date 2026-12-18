<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function employees(Request $request)
    {
        $query = $this->scopeCompany(Employee::query());

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('employee_code', 'like', "%{$term}%")
                    ->orWhere('designation', 'like', "%{$term}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function storeEmployee(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'employee_code' => 'nullable|string|max:40',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'join_date' => 'nullable|date',
            'salary' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $data['company_id'] = $this->activeCompanyId();
        $data['branch_id'] = $request->input('branch_id');
        if (empty($data['employee_code'])) {
            $data['employee_code'] = 'EMP-' . str_pad((string) (Employee::count() + 1), 3, '0', STR_PAD_LEFT);
        }

        $employee = Employee::create($data);

        return response()->json(['success' => true, 'message' => 'Employee added', 'data' => $employee], 201);
    }

    public function updateEmployee(Request $request, Employee $employee)
    {
        $this->guardCompanyOwnership($employee);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'employee_code' => 'nullable|string|max:40',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'join_date' => 'nullable|date',
            'salary' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $employee->update($data);

        return response()->json(['success' => true, 'message' => 'Employee updated', 'data' => $employee->fresh()]);
    }

    public function destroyEmployee(Employee $employee)
    {
        $this->guardCompanyOwnership($employee);
        Attendance::where('employee_id', $employee->id)->delete();
        $employee->delete();

        return response()->json(['success' => true, 'message' => 'Employee deleted']);
    }

    public function index(Request $request)
    {
        $date = $request->get('date', Carbon::today()->toDateString());
        $month = $request->get('month'); // YYYY-MM

        $query = $this->scopeCompany(Attendance::query())->with('employee:id,name,employee_code,designation,department');

        if ($month) {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
            $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();
            $query->whereBetween('attendance_date', [$start, $end]);
        } else {
            $query->whereDate('attendance_date', $date);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderByDesc('attendance_date')->orderBy('employee_id')->get(),
            'date' => $date,
        ]);
    }

    public function mark(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'attendance_date' => 'required|date',
            'status' => 'required|in:present,absent,half_day,leave',
            'check_in' => 'nullable',
            'check_out' => 'nullable',
            'notes' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $this->guardCompanyOwnership($employee);

        $attendance = Attendance::updateOrCreate(
            ['employee_id' => $employee->id, 'attendance_date' => $data['attendance_date']],
            [
                'company_id' => $this->activeCompanyId(),
                'branch_id' => $employee->branch_id,
                'status' => $data['status'],
                'check_in' => $data['check_in'] ?? null,
                'check_out' => $data['check_out'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return response()->json(['success' => true, 'message' => 'Attendance saved', 'data' => $attendance->load('employee:id,name,employee_code,designation')], 201);
    }

    public function bulkMark(Request $request)
    {
        $data = $request->validate([
            'attendance_date' => 'required|date',
            'records' => 'required|array|min:1',
            'records.*.employee_id' => 'required|exists:employees,id',
            'records.*.status' => 'required|in:present,absent,half_day,leave',
            'records.*.check_in' => 'nullable',
            'records.*.check_out' => 'nullable',
            'records.*.notes' => 'nullable|string|max:255',
        ]);

        $count = 0;
        foreach ($data['records'] as $row) {
            $employee = Employee::find($row['employee_id']);
            if (! $employee) {
                continue;
            }
            Attendance::updateOrCreate(
                ['employee_id' => $employee->id, 'attendance_date' => $data['attendance_date']],
                [
                    'company_id' => $this->activeCompanyId(),
                    'branch_id' => $employee->branch_id,
                    'status' => $row['status'],
                    'check_in' => $row['check_in'] ?? null,
                    'check_out' => $row['check_out'] ?? null,
                    'notes' => $row['notes'] ?? null,
                ]
            );
            $count++;
        }

        return response()->json(['success' => true, 'message' => "Attendance saved for {$count} employees", 'count' => $count]);
    }

    public function destroy(Request $request, Attendance $attendance)
    {
        $this->guardCompanyOwnership($attendance);
        $attendance->delete();

        return response()->json(['success' => true, 'message' => 'Attendance removed']);
    }

    public function summary(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth();
        $today = Carbon::today()->toDateString();

        $employees = $this->scopeCompany(Employee::query())->where('status', 'active')->get();
        $records = $this->scopeCompany(Attendance::query())
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $counts = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0];
        foreach ($records as $r) {
            if (isset($counts[$r->status])) {
                $counts[$r->status]++;
            }
        }

        $todayRecords = $records->filter(fn ($r) => $r->attendance_date?->toDateString() === $today);
        $todayCounts = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0];
        foreach ($todayRecords as $r) {
            if (isset($todayCounts[$r->status])) {
                $todayCounts[$r->status]++;
            }
        }

        $byEmployee = $employees->map(function ($emp) use ($records) {
            $empRecords = $records->where('employee_id', $emp->id);
            return [
                'id' => $emp->id,
                'name' => $emp->name,
                'employee_code' => $emp->employee_code,
                'designation' => $emp->designation,
                'present' => $empRecords->where('status', 'present')->count(),
                'absent' => $empRecords->where('status', 'absent')->count(),
                'half_day' => $empRecords->where('status', 'half_day')->count(),
                'leave' => $empRecords->where('status', 'leave')->count(),
                'total_marked' => $empRecords->count(),
                'attendance_percent' => $empRecords->count() > 0
                    ? round((($empRecords->where('status', 'present')->count() + $empRecords->where('status', 'half_day')->count() * 0.5) / $empRecords->count()) * 100, 1)
                    : 0,
            ];
        })->values();

        // Last 7 days trend (present count)
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i)->toDateString();
            $dayRecords = $this->scopeCompany(Attendance::query())->whereDate('attendance_date', $d)->get();
            $trend[] = [
                'date' => $d,
                'label' => Carbon::parse($d)->format('d M'),
                'present' => $dayRecords->where('status', 'present')->count(),
                'absent' => $dayRecords->where('status', 'absent')->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'total_employees' => $employees->count(),
                'month_counts' => $counts,
                'today_counts' => $todayCounts,
                'today_marked' => $todayRecords->count(),
                'by_employee' => $byEmployee,
                'trend' => $trend,
            ],
        ]);
    }
}
