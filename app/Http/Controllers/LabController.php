<?php

namespace App\Http\Controllers;

use App\Models\LabParameter;
use App\Models\LabReport;
use App\Models\LabReportResult;
use App\Models\LabReportType;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LabController extends Controller
{
    // ---------- Report Types (lab tests) ----------
    public function reportTypes()
    {
        $types = $this->scopeCompany(LabReportType::query())
            ->with('parameters')
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $types]);
    }

    public function storeReportType(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:40',
            'sample_type' => 'nullable|string|max:80',
            'price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
            'parameters' => 'array',
            'parameters.*.name' => 'required_with:parameters|string|max:120',
            'parameters.*.unit' => 'nullable|string|max:40',
            'parameters.*.normal_range' => 'nullable|string|max:80',
        ]);

        $type = LabReportType::create([
            'company_id' => $this->activeCompanyId(),
            'name' => $data['name'],
            'code' => $data['code'] ?? ('TEST-' . str_pad((string) (LabReportType::count() + 1), 3, '0', STR_PAD_LEFT)),
            'sample_type' => $data['sample_type'] ?? null,
            'price' => $data['price'] ?? 0,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        foreach ($data['parameters'] ?? [] as $i => $param) {
            $type->parameters()->create([
                'name' => $param['name'],
                'unit' => $param['unit'] ?? null,
                'normal_range' => $param['normal_range'] ?? null,
                'sort_order' => $i,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Report type created', 'data' => $type->load('parameters')], 201);
    }

    public function updateReportType(Request $request, LabReportType $reportType)
    {
        $this->guardCompanyOwnership($reportType);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'code' => 'nullable|string|max:40',
            'sample_type' => 'nullable|string|max:80',
            'price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
            'parameters' => 'array',
            'parameters.*.name' => 'required_with:parameters|string|max:120',
            'parameters.*.unit' => 'nullable|string|max:40',
            'parameters.*.normal_range' => 'nullable|string|max:80',
        ]);

        $reportType->update(collect($data)->except('parameters')->toArray());

        if (array_key_exists('parameters', $data)) {
            $reportType->parameters()->delete();
            foreach ($data['parameters'] as $i => $param) {
                $reportType->parameters()->create([
                    'name' => $param['name'],
                    'unit' => $param['unit'] ?? null,
                    'normal_range' => $param['normal_range'] ?? null,
                    'sort_order' => $i,
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Report type updated', 'data' => $reportType->fresh('parameters')]);
    }

    public function destroyReportType(LabReportType $reportType)
    {
        $this->guardCompanyOwnership($reportType);
        $reportType->parameters()->delete();
        $reportType->delete();

        return response()->json(['success' => true, 'message' => 'Report type deleted']);
    }

    // ---------- Lab Reports ----------
    public function reports(Request $request)
    {
        $query = $this->scopeCompany(LabReport::query())->with('reportType:id,name,code,sample_type,price');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('report_type_id')) {
            $query->where('report_type_id', $request->report_type_id);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('patient_name', 'like', "%{$term}%")
                    ->orWhere('report_no', 'like', "%{$term}%")
                    ->orWhere('patient_phone', 'like', "%{$term}%")
                    ->orWhere('doctor_name', 'like', "%{$term}%");
            });
        }

        $reports = $query->orderByDesc('id')->paginate($request->get('per_page', 15));

        return response()->json(['success' => true, 'data' => $reports]);
    }

    public function showReport(LabReport $report)
    {
        $this->guardCompanyOwnership($report);
        $report->load(['reportType', 'results']);

        return response()->json(['success' => true, 'data' => $report]);
    }

    public function storeReport(Request $request)
    {
        $data = $request->validate([
            'patient_name' => 'required|string|max:150',
            'patient_phone' => 'nullable|string|max:30',
            'patient_age' => 'nullable|string|max:20',
            'patient_gender' => 'nullable|string|max:20',
            'doctor_name' => 'nullable|string|max:150',
            'report_type_id' => 'required|exists:lab_report_types,id',
            'sample_type' => 'nullable|string|max:80',
            'collected_at' => 'nullable|date',
            'reported_at' => 'nullable|date',
            'status' => 'nullable|in:pending,completed,delivered',
            'notes' => 'nullable|string',
            'results' => 'array',
            'results.*.parameter_name' => 'required_with:results|string|max:120',
            'results.*.value' => 'nullable|string|max:120',
            'results.*.unit' => 'nullable|string|max:40',
            'results.*.normal_range' => 'nullable|string|max:80',
        ]);

        $type = LabReportType::findOrFail($data['report_type_id']);
        $this->guardCompanyOwnership($type);

        $year = Carbon::now()->format('Y');
        $next = LabReport::whereYear('created_at', $year)->count() + 1;

        $report = LabReport::create([
            'company_id' => $this->activeCompanyId(),
            'branch_id' => $request->input('branch_id'),
            'report_no' => 'LAB/' . $year . '/' . str_pad((string) $next, 4, '0', STR_PAD_LEFT),
            'patient_name' => $data['patient_name'],
            'patient_phone' => $data['patient_phone'] ?? null,
            'patient_age' => $data['patient_age'] ?? null,
            'patient_gender' => $data['patient_gender'] ?? null,
            'doctor_name' => $data['doctor_name'] ?? null,
            'report_type_id' => $type->id,
            'sample_type' => $data['sample_type'] ?? $type->sample_type,
            'collected_at' => $data['collected_at'] ?? null,
            'reported_at' => $data['reported_at'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'total_amount' => $type->price,
            'notes' => $data['notes'] ?? null,
        ]);

        $results = $data['results'] ?? $type->parameters->map(fn ($p) => [
            'parameter_name' => $p->name,
            'value' => null,
            'unit' => $p->unit,
            'normal_range' => $p->normal_range,
        ])->all();

        foreach ($results as $i => $row) {
            LabReportResult::create([
                'lab_report_id' => $report->id,
                'parameter_name' => $row['parameter_name'],
                'value' => $row['value'] ?? null,
                'unit' => $row['unit'] ?? null,
                'normal_range' => $row['normal_range'] ?? null,
                'sort_order' => $i,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Lab report created', 'data' => $report->load(['reportType', 'results'])], 201);
    }

    public function updateReport(Request $request, LabReport $report)
    {
        $this->guardCompanyOwnership($report);

        $data = $request->validate([
            'patient_name' => 'sometimes|required|string|max:150',
            'patient_phone' => 'nullable|string|max:30',
            'patient_age' => 'nullable|string|max:20',
            'patient_gender' => 'nullable|string|max:20',
            'doctor_name' => 'nullable|string|max:150',
            'sample_type' => 'nullable|string|max:80',
            'collected_at' => 'nullable|date',
            'reported_at' => 'nullable|date',
            'status' => 'nullable|in:pending,completed,delivered',
            'notes' => 'nullable|string',
            'results' => 'array',
            'results.*.parameter_name' => 'required_with:results|string|max:120',
            'results.*.value' => 'nullable|string|max:120',
            'results.*.unit' => 'nullable|string|max:40',
            'results.*.normal_range' => 'nullable|string|max:80',
        ]);

        $report->update(collect($data)->except('results')->toArray());

        if (array_key_exists('results', $data)) {
            $report->results()->delete();
            foreach ($data['results'] as $i => $row) {
                $report->results()->create([
                    'parameter_name' => $row['parameter_name'],
                    'value' => $row['value'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'normal_range' => $row['normal_range'] ?? null,
                    'sort_order' => $i,
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Lab report updated', 'data' => $report->fresh(['reportType', 'results'])]);
    }

    public function destroyReport(LabReport $report)
    {
        $this->guardCompanyOwnership($report);
        $report->results()->delete();
        $report->delete();

        return response()->json(['success' => true, 'message' => 'Lab report deleted']);
    }

    public function summary()
    {
        $reports = $this->scopeCompany(LabReport::query())->get();

        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        return response()->json([
            'success' => true,
            'data' => [
                'total_reports' => $reports->count(),
                'pending' => $reports->where('status', 'pending')->count(),
                'completed' => $reports->where('status', 'completed')->count(),
                'delivered' => $reports->where('status', 'delivered')->count(),
                'today_reports' => $this->scopeCompany(LabReport::query())->whereDate('created_at', Carbon::today()->toDateString())->count(),
                'month_revenue' => (float) $this->scopeCompany(LabReport::query())->whereBetween('created_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59'])->sum('total_amount'),
                'report_types' => $this->scopeCompany(LabReportType::query())->where('status', 'active')->count(),
                'recent_reports' => $this->scopeCompany(LabReport::query())
                    ->with('reportType:id,name')
                    ->orderByDesc('id')->limit(6)->get(),
            ],
        ]);
    }
}
