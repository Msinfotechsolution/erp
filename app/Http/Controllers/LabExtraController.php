<?php

namespace App\Http\Controllers;

use App\Models\LabCustomer;
use App\Models\LabEnquiry;
use App\Models\LabInvoice;
use App\Models\LabParameter;
use App\Models\LabReport;
use App\Models\LabReportType;
use App\Models\LabSetting;
use App\Models\LabStaff;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LabExtraController extends Controller
{
    // ---------- Parameters ----------
    public function parameters(Request $request)
    {
        $query = LabParameter::query()->with('reportType:id,name,company_id');
        if ($request->filled('report_type_id')) {
            $query->where('report_type_id', $request->report_type_id);
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $companyId = $this->activeCompanyId();
        if ($companyId) {
            $query->whereHas('reportType', fn ($q) => $q->where('company_id', $companyId));
        }
        return response()->json(['success' => true, 'data' => $query->orderBy('report_type_id')->orderBy('sort_order')->get()]);
    }

    public function storeParameter(Request $request)
    {
        $data = $request->validate([
            'report_type_id' => 'required|exists:lab_report_types,id',
            'name' => 'required|string|max:120',
            'unit' => 'nullable|string|max:40',
            'normal_range' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer',
        ]);
        $type = LabReportType::findOrFail($data['report_type_id']);
        $this->guardCompanyOwnership($type);
        $data['sort_order'] = $data['sort_order'] ?? (int) LabParameter::where('report_type_id', $type->id)->max('sort_order') + 1;
        $param = LabParameter::create($data);
        return response()->json(['success' => true, 'message' => 'Parameter created', 'data' => $param->load('reportType:id,name')], 201);
    }

    public function updateParameter(Request $request, $parameter)
    {
        $param = LabParameter::with('reportType')->findOrFail($parameter);
        $this->guardCompanyOwnership($param->reportType);
        $data = $request->validate([
            'report_type_id' => 'sometimes|required|exists:lab_report_types,id',
            'name' => 'sometimes|required|string|max:120',
            'unit' => 'nullable|string|max:40',
            'normal_range' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer',
        ]);
        $param->update($data);
        return response()->json(['success' => true, 'message' => 'Parameter updated', 'data' => $param->fresh('reportType:id,name')]);
    }

    public function destroyParameter($parameter)
    {
        $param = LabParameter::with('reportType')->findOrFail($parameter);
        $this->guardCompanyOwnership($param->reportType);
        $param->delete();
        return response()->json(['success' => true, 'message' => 'Parameter moved to trash']);
    }

    // ---------- Customers ----------
    public function customers(Request $request)
    {
        $query = $this->scopeCompany(LabCustomer::query());
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }
        return response()->json(['success' => true, 'data' => $query->orderByDesc('id')->get()]);
    }

    public function storeCustomer(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'gender' => 'nullable|string|max:20',
            'age' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);
        $data['company_id'] = $this->activeCompanyId();
        $row = LabCustomer::create($data);
        return response()->json(['success' => true, 'message' => 'Customer created', 'data' => $row], 201);
    }

    public function updateCustomer(Request $request, LabCustomer $customer)
    {
        $this->guardCompanyOwnership($customer);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'gender' => 'nullable|string|max:20',
            'age' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);
        $customer->update($data);
        return response()->json(['success' => true, 'message' => 'Customer updated', 'data' => $customer]);
    }

    public function destroyCustomer(LabCustomer $customer)
    {
        $this->guardCompanyOwnership($customer);
        $customer->delete();
        return response()->json(['success' => true, 'message' => 'Customer deleted']);
    }

    // ---------- Enquiries & Traffic ----------
    public function enquiries(Request $request)
    {
        $query = $this->scopeCompany(LabEnquiry::query());
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%"));
        }
        $rows = $query->orderByDesc('id')->get();
        $stats = [
            'total' => $this->scopeCompany(LabEnquiry::query())->count(),
            'new' => $this->scopeCompany(LabEnquiry::query())->where('status', 'new')->count(),
            'follow_up' => $this->scopeCompany(LabEnquiry::query())->where('status', 'follow_up')->count(),
            'converted' => $this->scopeCompany(LabEnquiry::query())->where('status', 'converted')->count(),
            'today' => $this->scopeCompany(LabEnquiry::query())->whereDate('created_at', Carbon::today()->toDateString())->count(),
            'by_source' => $this->scopeCompany(LabEnquiry::query())->selectRaw('source, count(*) as total')->groupBy('source')->pluck('total', 'source'),
        ];
        return response()->json(['success' => true, 'data' => $rows, 'stats' => $stats]);
    }

    public function storeEnquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'subject' => 'nullable|string|max:150',
            'message' => 'nullable|string',
            'source' => 'nullable|string|max:40',
            'status' => 'nullable|string|max:30',
            'notes' => 'nullable|string',
        ]);
        $data['company_id'] = $this->activeCompanyId();
        $row = LabEnquiry::create($data);
        return response()->json(['success' => true, 'message' => 'Enquiry saved', 'data' => $row], 201);
    }

    public function updateEnquiry(Request $request, LabEnquiry $enquiry)
    {
        $this->guardCompanyOwnership($enquiry);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'subject' => 'nullable|string|max:150',
            'message' => 'nullable|string',
            'source' => 'nullable|string|max:40',
            'status' => 'nullable|string|max:30',
            'notes' => 'nullable|string',
        ]);
        $enquiry->update($data);
        return response()->json(['success' => true, 'message' => 'Enquiry updated', 'data' => $enquiry]);
    }

    public function destroyEnquiry(LabEnquiry $enquiry)
    {
        $this->guardCompanyOwnership($enquiry);
        $enquiry->delete();
        return response()->json(['success' => true, 'message' => 'Enquiry deleted']);
    }

    // ---------- Staff Team ----------
    public function staff(Request $request)
    {
        $query = $this->scopeCompany(LabStaff::query());
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
        }
        return response()->json(['success' => true, 'data' => $query->orderByDesc('id')->get()]);
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'role' => 'nullable|string|max:40',
            'status' => 'nullable|in:active,inactive',
        ]);
        $data['company_id'] = $this->activeCompanyId();
        $row = LabStaff::create($data);
        return response()->json(['success' => true, 'message' => 'Staff created', 'data' => $row], 201);
    }

    public function updateStaff(Request $request, LabStaff $staff)
    {
        $this->guardCompanyOwnership($staff);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'role' => 'nullable|string|max:40',
            'status' => 'nullable|in:active,inactive',
        ]);
        $staff->update($data);
        return response()->json(['success' => true, 'message' => 'Staff updated', 'data' => $staff]);
    }

    public function destroyStaff(LabStaff $staff)
    {
        $this->guardCompanyOwnership($staff);
        $staff->delete();
        return response()->json(['success' => true, 'message' => 'Staff deleted']);
    }

    // ---------- Invoices ----------
    private function nextInvoiceNo(bool $custom = false): string
    {
        $prefix = $custom ? 'LAB-CINV-' : 'LAB-INV-';
        $last = LabInvoice::where('invoice_no', 'like', $prefix . '%')->orderByDesc('id')->value('invoice_no');
        $num = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;
        return $prefix . str_pad((string) $num, 5, '0', STR_PAD_LEFT);
    }

    public function invoices(Request $request)
    {
        $query = $this->scopeCompany(LabInvoice::query());
        if ($request->filled('is_custom')) {
            $query->where('is_custom', filter_var($request->is_custom, FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%"));
        }
        return response()->json(['success' => true, 'data' => $query->orderByDesc('id')->get()]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate([
            'lab_report_id' => 'nullable|exists:lab_reports,id',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'invoice_date' => 'nullable|date',
            'subtotal' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:255',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string|max:150',
            'items.*.qty' => 'nullable|numeric|min:0',
            'items.*.rate' => 'nullable|numeric|min:0',
        ]);

        $items = [];
        $subtotal = 0;
        if (! empty($data['items'])) {
            $isCustom = true;
            foreach ($data['items'] as $item) {
                $qty = (float) ($item['qty'] ?? 1);
                $rate = (float) ($item['rate'] ?? 0);
                $amount = $qty * $rate;
                $subtotal += $amount;
                $items[] = ['name' => $item['name'], 'qty' => $qty, 'rate' => $rate, 'amount' => $amount];
            }
            $customerName = $data['customer_name'] ?? 'Walk-in Customer';
            $customerPhone = $data['customer_phone'] ?? null;
            $reportId = null;
        } else {
            $isCustom = false;
            $report = ! empty($data['lab_report_id']) ? LabReport::findOrFail($data['lab_report_id']) : null;
            if (! $report && empty($data['customer_name'])) {
                return response()->json(['success' => false, 'message' => 'Select a report or enter customer name'], 422);
            }
            $subtotal = $report ? (float) $report->total_amount : (float) ($data['subtotal'] ?? 0);
            $customerName = $data['customer_name'] ?? $report?->patient_name;
            $customerPhone = $data['customer_phone'] ?? $report?->patient_phone;
            $reportId = $report?->id;
            if ($report) {
                $items[] = ['name' => 'Lab service - ' . ($report->report_no ?: 'Report'), 'qty' => 1, 'rate' => $subtotal, 'amount' => $subtotal];
            }
        }

        $discount = (float) ($data['discount'] ?? 0);
        $gstRate = (float) ($data['gst_rate'] ?? 0);
        $taxable = max(0, $subtotal - $discount);
        $gstAmount = round($taxable * $gstRate / 100, 2);
        $total = round($taxable + $gstAmount, 2);

        $invoice = LabInvoice::create([
            'company_id' => $this->activeCompanyId(),
            'invoice_no' => $this->nextInvoiceNo($isCustom),
            'lab_report_id' => $reportId,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'invoice_date' => $data['invoice_date'] ?? Carbon::today()->toDateString(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'gst_rate' => $gstRate,
            'gst_amount' => $gstAmount,
            'total' => $total,
            'payment_status' => 'unpaid',
            'is_custom' => $isCustom,
            'items' => json_encode($items),
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Invoice created', 'data' => $invoice], 201);
    }

    public function updateInvoice(Request $request, LabInvoice $invoice)
    {
        $this->guardCompanyOwnership($invoice);
        $data = $request->validate([
            'payment_status' => 'sometimes|in:paid,unpaid',
            'discount' => 'sometimes|numeric|min:0',
            'gst_rate' => 'sometimes|numeric|min:0|max:100',
            'customer_name' => 'sometimes|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:255',
        ]);
        $invoice->fill(collect($data)->except(['discount', 'gst_rate'])->toArray());
        if (array_key_exists('discount', $data) || array_key_exists('gst_rate', $data)) {
            $discount = (float) ($data['discount'] ?? $invoice->discount);
            $gstRate = (float) ($data['gst_rate'] ?? $invoice->gst_rate);
            $taxable = max(0, (float) $invoice->subtotal - $discount);
            $invoice->discount = $discount;
            $invoice->gst_rate = $gstRate;
            $invoice->gst_amount = round($taxable * $gstRate / 100, 2);
            $invoice->total = round($taxable + $invoice->gst_amount, 2);
        }
        $invoice->save();
        return response()->json(['success' => true, 'message' => 'Invoice updated', 'data' => $invoice->fresh()]);
    }

    public function destroyInvoice(LabInvoice $invoice)
    {
        $this->guardCompanyOwnership($invoice);
        $invoice->delete();
        return response()->json(['success' => true, 'message' => 'Invoice deleted']);
    }

    // ---------- Trash & Archive ----------
    public function trash()
    {
        $reports = LabReport::onlyTrashed()->orderByDesc('deleted_at')->get()->map(fn ($r) => [
            'id' => $r->id, 'type' => 'report', 'title' => ($r->report_no ?: 'Report #' . $r->id) . ' - ' . $r->patient_name,
            'subtitle' => $r->status, 'deleted_at' => $r->deleted_at,
        ]);
        $types = LabReportType::onlyTrashed()->orderByDesc('deleted_at')->get()->map(fn ($r) => [
            'id' => $r->id, 'type' => 'type', 'title' => $r->name, 'subtitle' => 'Test type', 'deleted_at' => $r->deleted_at,
        ]);
        $params = LabParameter::onlyTrashed()->with('reportType')->orderByDesc('deleted_at')->get()->map(fn ($r) => [
            'id' => $r->id, 'type' => 'parameter', 'title' => $r->name, 'subtitle' => $r->reportType?->name ?: 'Parameter', 'deleted_at' => $r->deleted_at,
        ]);
        return response()->json(['success' => true, 'data' => $reports->concat($types)->concat($params)->values()]);
    }

    private function trashModel(string $type, $id)
    {
        $map = [
            'report' => LabReport::class, 'type' => LabReportType::class, 'parameter' => LabParameter::class,
        ];
        abort_unless(isset($map[$type]), 404);
        return $map[$type]::onlyTrashed()->findOrFail($id);
    }

    public function restoreTrash($type, $id)
    {
        $model = $this->trashModel($type, $id);
        $model->restore();
        return response()->json(['success' => true, 'message' => 'Item restored']);
    }

    public function forceDeleteTrash($type, $id)
    {
        $model = $this->trashModel($type, $id);
        if ($type === 'report') {
            $model->results()->delete();
        }
        $model->forceDelete();
        return response()->json(['success' => true, 'message' => 'Item permanently deleted']);
    }

    public function emptyTrash()
    {
        foreach ([LabReport::class, LabReportType::class, LabParameter::class] as $cls) {
            foreach ($cls::onlyTrashed()->get() as $row) {
                if ($row instanceof LabReport) {
                    $row->results()->delete();
                }
                $row->forceDelete();
            }
        }
        return response()->json(['success' => true, 'message' => 'Trash emptied']);
    }

    // ---------- Settings & Website CMS ----------
    private function labSettings()
    {
        $companyId = $this->activeCompanyId();
        return LabSetting::firstOrCreate(
            ['company_id' => $companyId],
            [
                'lab_name' => 'Chendur Foods',
                'tagline' => 'Accurate diagnostics with care',
                'phone' => '+91 98765 43210',
                'email' => 'lab@chendurfoods.com',
                'address' => '12, Main Road, Chennai, Tamil Nadu',
                'gstin' => '',
                'report_prefix' => 'LAB',
                'report_footer' => 'This report is for clinical reference only. Please consult your doctor.',
                'hero_title' => 'Chendur Foods - Trusted Diagnostics',
                'hero_subtitle' => 'Blood tests, health packages and fast digital reports',
                'about_text' => 'We provide accurate lab testing with modern equipment and experienced technicians.',
                'cms_phone' => '+91 98765 43210',
                'cms_email' => 'care@chendurfoods.com',
            ]
        );
    }

    public function settings()
    {
        return response()->json(['success' => true, 'data' => $this->labSettings()]);
    }

    public function updateSettings(Request $request)
    {
        $settings = $this->labSettings();
        $data = $request->validate([
            'lab_name' => 'nullable|string|max:150',
            'tagline' => 'nullable|string|max:200',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:255',
            'gstin' => 'nullable|string|max:40',
            'report_prefix' => 'nullable|string|max:20',
            'report_footer' => 'nullable|string|max:255',
            'hero_title' => 'nullable|string|max:180',
            'hero_subtitle' => 'nullable|string|max:255',
            'about_text' => 'nullable|string',
            'cms_phone' => 'nullable|string|max:40',
            'cms_email' => 'nullable|email|max:150',
        ]);
        $settings->update($data);
        return response()->json(['success' => true, 'message' => 'Settings saved', 'data' => $settings->fresh()]);
    }
}
