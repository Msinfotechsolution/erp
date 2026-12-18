<?php
namespace App\Http\Controllers\Kl;
use App\Http\Controllers\Controller;
use App\Models\Kl\KlReport;
use App\Models\Kl\KlInvoice;
use App\Models\Kl\KlLabSetting;
use App\Models\Kl\KlCustomerGroup;
use App\Models\Kl\KlCustomer;
use App\Models\Kl\KlReportType;
use App\Models\Kl\KlInvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\PdfFont;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    private function resolveUser(Request $request) {
        $user = $request->user();
        if ($user) {
            \Illuminate\Support\Facades\Auth::setUser($user);
            return $user;
        }
        $token = $request->bearerToken() ?? $request->query('token');
        if ($token) {
            try {
                $at = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
                if ($at && $at->tokenable) {
                    \Illuminate\Support\Facades\Auth::setUser($at->tokenable);
                    return $at->tokenable;
                }
            } catch (\Throwable $e) {}
        }
        return null;
    }

    public function index(Request $request) {
        $q = KlInvoice::with(['report.reportType', 'report.customer'])->latest();
        if ($search = $request->search) {
            $q->where(function($qq) use ($search){
                $qq->where('invoice_no','like',"%$search%")
                  ->orWhere('party_name','like',"%$search%")
                  ->orWhere('customer_name','like',"%$search%");
            });
        }
        if ($request->company) $q->where(function($qq) use ($request){ $qq->where('party_name','like',"%{$request->company}%")->orWhere('customer_name','like',"%{$request->company}%"); });
        if ($request->status) $q->where('status', $request->status);
        if ($request->report_type_id) $q->whereHas('report', fn($qq)=> $qq->where('report_type_id', $request->report_type_id));
        if ($request->has('is_custom')) {
            $q->where('is_custom', $request->boolean('is_custom'));
        } else {
            $q->where(function($qq){ $qq->where('is_custom', false)->orWhereNull('is_custom'); });
        }
        if ($request->from) $q->whereDate('created_at','>=',$request->from);
        if ($request->to) $q->whereDate('created_at','<=',$request->to);
        if ($request->customer_id) $q->whereHas('report', fn($qq)=> $qq->where('customer_id', $request->customer_id));

        $stats = [
            'total_invoices' => (clone $q)->count(),
            'total_revenue' => round((clone $q)->sum('total_amount'),2),
            'paid_revenue' => round((clone $q)->where('status','paid')->sum('total_amount'),2),
            'unpaid_revenue' => round((clone $q)->where('status','unpaid')->sum('total_amount'),2),
            'paid_count' => (clone $q)->where('status','paid')->count(),
            'unpaid_count' => (clone $q)->where('status','unpaid')->count(),
        ];

        $perPage = $request->input('per_page', 15);
        $paginated = $q->paginate($perPage);
        return response()->json(array_merge($paginated->toArray(), ['stats'=>$stats]));
    }

    public function show(Request $request, $reportId) {
        $this->resolveUser($request);
        $report = KlReport::with(['reportType','results.parameter','customer'])->findOrFail($reportId);
        $invoice = $this->invoiceFor($report);
        return response()->json($invoice);
    }

    // Edit invoice line rates & quantities
    public function updateItems(Request $request, $reportId) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin()) && method_exists($user, 'hasPermission') && !$user->hasPermission('invoices')) {
            return response()->json(['message'=>'Admin or Invoice permission required'], 403);
        }
        $report = KlReport::with(['results.parameter'])->findOrFail($reportId);
        $invoice = KlInvoice::where('report_id',$report->id)->first() ?? $this->ensureInvoice($report);
        
        $data = $request->validate([
            'items'=>'required|array|min:1',
            'items.*.id'=>'nullable|integer',
            'items.*.parameter_id'=>'nullable|integer',
            'items.*.name'=>'nullable|string',
            'items.*.rate'=>'required|numeric|min:0|max:9999999',
            'items.*.qty'=>'required|integer|min:0|max:99999',
        ]);

        if ($invoice->items()->count() === 0) {
            $invoice->syncItems($report);
        }

        foreach ($data['items'] as $in) {
            $item = null;
            if (!empty($in['id'])) {
                $item = $invoice->items()->where('id', $in['id'])->first();
            }
            if (!$item && !empty($in['parameter_id'])) {
                $item = $invoice->items()->where('parameter_id', $in['parameter_id'])->first();
            }
            if ($item) {
                $rate = round(floatval($in['rate']), 2);
                $qty = max(0, (int)$in['qty']);
                $item->rate = $rate;
                $item->qty = $qty;
                $item->amount = round($rate * $qty, 2);
                $item->save();
            } else if (!empty($in['parameter_id'])) {
                $param = \App\Models\Kl\KlParameter::find($in['parameter_id']);
                $rate = round(floatval($in['rate']), 2);
                $qty = max(0, (int)$in['qty']);
                \App\Models\Kl\KlInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'parameter_id' => $in['parameter_id'],
                    'name' => $param ? $param->name : ($in['name'] ?? 'Test'),
                    'unit' => $param ? $param->unit : null,
                    'hsn_code' => $param ? $param->hsn_code : null,
                    'rate' => $rate,
                    'qty' => $qty,
                    'amount' => round($rate * $qty, 2),
                    'display_order' => $invoice->items()->count() + 1,
                ]);
            } else if (!empty($in['name'])) {
                $rate = round(floatval($in['rate']), 2);
                $qty = max(0, (int)$in['qty']);
                KlInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'parameter_id' => null,
                    'name' => $in['name'],
                    'unit' => $in['unit'] ?? null,
                    'hsn_code' => $in['hsn_code'] ?? null,
                    'rate' => $rate,
                    'qty' => $qty,
                    'amount' => round($rate * $qty, 2),
                    'display_order' => $invoice->items()->count() + 1,
                ]);
            }
        }
        $invoice->recalcTotals();
        return response()->json($invoice->fresh('items'));
    }

    public function toggleStatus(Request $request, $reportId) {
        $data = $request->validate(['status'=>'required|in:paid,unpaid,partial']);
        $invoice = KlInvoice::where('report_id',$reportId)->firstOrFail();
        $invoice->status = $data['status'];
        $invoice->save();
        return response()->json($invoice);
    }

    public function toggleGst(Request $request, $reportId) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin()) && method_exists($user, 'hasPermission') && !$user->hasPermission('invoices')) {
            return response()->json(['message'=>'Admin only'], 403);
        }
        $data = $request->validate(['gst_enabled'=>'required|boolean', 'gst_percent'=>'sometimes|numeric|min:0|max:100']);
        $invoice = KlInvoice::where('report_id',$reportId)->firstOrFail();
        $invoice->gst_enabled = $data['gst_enabled'];
        if (isset($data['gst_percent'])) $invoice->gst_percent = $data['gst_percent'];
        $invoice->gst_amount = $invoice->gst_enabled ? round($invoice->subtotal * $invoice->gst_percent / 100,2) : 0;
        $invoice->total_amount = $invoice->subtotal + $invoice->gst_amount;
        $invoice->save();
        return response()->json($invoice);
    }

    public function pdf(Request $request, $reportId) {
        $this->resolveUser($request);
        $report = KlReport::with(['reportType','results.parameter','customer'])->findOrFail($reportId);
        $invoice = $this->invoiceFor($report);
        $lab = KlLabSetting::current();
        $pdf = Pdf::loadView('pdf.invoice', compact('report','invoice','lab'));
        PdfFont::apply($pdf);
        $pdf->setPaper('A4','portrait');
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$invoice->invoice_no.'.pdf"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function downloadPdf(Request $request, $reportId) {
        $this->resolveUser($request);
        $report = KlReport::with(['reportType','results.parameter','customer'])->findOrFail($reportId);
        $invoice = $this->invoiceFor($report);
        $lab = KlLabSetting::current();
        $pdf = Pdf::loadView('pdf.invoice', compact('report','invoice','lab'));
        PdfFont::apply($pdf);
        $pdf->setPaper('A4','portrait');
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_no.'.pdf"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function word(Request $request, $reportId)
    {
        $this->resolveUser($request);
        $report = KlReport::with(['reportType','results.parameter'])->findOrFail($reportId);
        $invoice = $this->invoiceFor($report);
        $lab = KlLabSetting::current();
        $html = view('word.invoice', compact('report','invoice','lab'))->render();
        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="'.$invoice->invoice_no.'.doc"',
        ]);
    }

    public function downloadWord(Request $request, $reportId)
    {
        $this->resolveUser($request);
        $report = KlReport::with(['reportType','results.parameter'])->findOrFail($reportId);
        $invoice = $this->invoiceFor($report);
        $lab = KlLabSetting::current();
        $html = view('word.invoice', compact('report','invoice','lab'))->render();
        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_no.'.doc"',
        ]);
    }

    // Invoice with line items (created/synced on first access)
    // ---------- Group / Bulk settlement ----------

    // Resolve member ids + match names for a group or a single customer
    private function scopeOf(Request $request): array {
        $data = $request->validate([
            'group_id'=>'sometimes|nullable|integer|exists:kl_customer_groups,id',
            'customer_id'=>'sometimes|nullable|integer|exists:kl_customers,id',
            'from'=>'nullable|date',
            'to'=>'nullable|date',
        ]);
        if (empty($data['group_id']) && empty($data['customer_id'])) {
            abort(response()->json(['message'=>'group_id or customer_id required'], 422));
        }
        $members = !empty($data['group_id'])
            ? KlCustomer::where('group_id', $data['group_id'])->get()
            : KlCustomer::whereIn('id', [$data['customer_id']])->get();
        $names = $members->flatMap(fn($c)=>[$c->name, $c->company_name, $c->contact_person])
            ->filter(fn($v)=> $v !== null && trim($v) !== '')
            ->unique()->values()->all();
        $from = ($data['from'] ?? null) ?: now()->startOfWeek()->toDateString();
        $to = ($data['to'] ?? null) ?: now()->endOfWeek()->toDateString();
        return [$members, $names, $from, $to, $data];
    }

    private function invoicesQuery($members, array $names) {
        $ids = $members->pluck('id');
        return KlInvoice::where(function ($qq) use ($ids, $names) {
            $qq->whereHas('report', fn($r) => $r->whereIn('customer_id', $ids))
               ->orWhereIn('party_name', $names)
               ->orWhereIn('customer_name', $names);
        })->where(function ($q) { $q->where('is_custom', false)->orWhereNull('is_custom'); });
    }

    private function reportsQuery($members, array $names, string $from, string $to) {
        $ids = $members->pluck('id');
        return KlReport::where(function ($q) use ($ids, $names) {
                $q->whereIn('kl_reports.customer_id', $ids)
                  ->orWhereIn('kl_reports.party_name', $names)
                  ->orWhereIn('kl_reports.customer_name', $names);
            })
            ->whereRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) >= ?', [$from])
            ->whereRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) <= ?', [$to]);
    }

    // Tab 2: Group Summary — party-wise invoice totals for the selected duration
    public function groupSummary(Request $request) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin())) return response()->json(['message'=>'Admin only'], 403);
        return response()->json($this->buildGroupSummary($request));
    }

    // Group Summary PDF download
    public function groupSummaryPdf(Request $request) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin())) return response()->json(['message'=>'Admin only'], 403);
        $data = $this->buildGroupSummary($request);
        $pdf = Pdf::loadView('pdf.group-summary', ['data'=>$data, 'lab'=>KlLabSetting::current()]);
        PdfFont::apply($pdf);
        $pdf->setPaper('A4', 'portrait');
        $who = $data['scope']==='group' ? ($data['group']->name ?? 'group') : ($data['customer']->name ?? 'party');
        $file = 'group-summary-'.preg_replace('/[^A-Za-z0-9]+/', '-', $who).'-'.$data['range']['from'].'-to-'.$data['range']['to'].'.pdf';
        return $pdf->download($file);
    }

    private function buildGroupSummary(Request $request): array {
        [$members, $names, $from, $to] = $this->scopeOf($request);

        $invoices = $this->invoicesQuery($members, $names)
            ->where(function($q) use ($from, $to) {
                $q->where(function($qq) use ($from, $to) {
                    $qq->whereDate('kl_invoices.created_at', '>=', $from)
                       ->whereDate('kl_invoices.created_at', '<=', $to);
                })->orWhereHas('report', function($r) use ($from, $to) {
                    $r->whereRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) >= ?', [$from])
                      ->whereRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) <= ?', [$to]);
                });
            })
            ->with('report:id,customer_id,party_name,customer_name')
            ->get(['id','invoice_no','report_id','party_name','customer_name','status','subtotal','gst_amount','total_amount','created_at']);

        $byMember = $members->mapWithKeys(fn($c) => [$c->id => [
            'customer_id'=>$c->id, 'party'=>$c->company_name ?: $c->name,
            'invoices'=>0, 'paid'=>0, 'unpaid'=>0, 'partial'=>0, 'amount'=>0.0, 'paid_amount'=>0.0,
        ]])->all();

        $unmatched = ['customer_id'=>null, 'party'=>'Other (unmatched)', 'invoices'=>0, 'paid'=>0, 'unpaid'=>0, 'partial'=>0, 'amount'=>0.0, 'paid_amount'=>0.0];
        $hasUnmatched = false;

        foreach ($invoices as $inv) {
            $target = null;
            $key = null;
            $cid = $inv->report?->customer_id;
            if ($cid && isset($byMember[$cid])) { $key = $cid; $target = $byMember[$cid]; }
            if (!$target) {
                $invName = trim((string)($inv->party_name ?: $inv->customer_name));
                foreach ($members as $c) {
                    foreach ([$c->name, $c->company_name, $c->contact_person] as $nm) {
                        if ($nm && strcasecmp(trim($nm), $invName) === 0) { $key = $c->id; $target = $byMember[$c->id]; break 3; }
                    }
                }
            }
            if (!$target) { $key = '__unmatched'; $target = $unmatched; }
            $target['invoices']++;
            $target[$inv->status] = ($target[$inv->status] ?? 0) + 1;
            $target['amount'] = round($target['amount'] + floatval($inv->total_amount), 2);
            if ($inv->status === 'paid') $target['paid_amount'] = round($target['paid_amount'] + floatval($inv->total_amount), 2);
            if ($key === '__unmatched') $unmatched = $target; else $byMember[$key] = $target;
        }

        $rows = array_values($byMember);
        if ($unmatched['invoices'] > 0) $rows[] = $unmatched;

        return [
            'group' => !empty($request->group_id) ? KlCustomerGroup::find($request->group_id) : null,
            'customer' => !empty($request->customer_id) ? KlCustomer::find($request->customer_id) : null,
            'scope' => !empty($request->group_id) ? 'group' : 'party',
            'range' => ['from'=>$from, 'to'=>$to],
            'rows' => $rows,
            'totals' => [
                'invoices' => (int)collect($rows)->sum('invoices'),
                'amount' => round(collect($rows)->sum('amount'), 2),
                'paid_amount' => round(collect($rows)->sum('paid_amount'), 2),
            ],
        ];
    }

    // Tab 3: Bulk Settlement — type-wise parameter breakdown, static rate + editable qty
    public function bulkSettlement(Request $request) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin())) return response()->json(['message'=>'Admin only'], 403);
        return response()->json($this->buildSettlement($request));
    }

    // Type-wise settlement bill PDF (Customer Account Statement format)
    public function settlementPdf(Request $request) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin())) return response()->json(['message'=>'Admin only'], 403);
        $data = $this->buildSettlement($request);

        // Apply edited rate / qty overrides from the screen if any
        $map = [];
        foreach ((array)$request->input('overrides', []) as $o) {
            if (!isset($o['type_id'], $o['parameter_id'])) continue;
            $map[$o['type_id'].':'.$o['parameter_id']] = [
                'rate' => round(floatval($o['rate'] ?? 0), 2),
                'qty' => max(0, (int)($o['qty'] ?? 0)),
            ];
        }
        $grand = 0.0;
        foreach ($data['types'] as &$ty) {
            foreach ($ty['rows'] as &$row) {
                $k = $ty['report_type_id'].':'.$row['parameter_id'];
                if (isset($map[$k])) {
                    $row['rate'] = $map[$k]['rate'];
                    $row['qty'] = $map[$k]['qty'];
                }
                $row['amount'] = round($row['rate'] * $row['qty'], 2);
            }
            unset($row);
            $ty['subtotal'] = round(collect($ty['rows'])->sum('amount'), 2);
            $grand += $ty['subtotal'];
        }
        unset($ty);
        $data['grand_total'] = round($grand, 2);
        $data['edited'] = count($map) > 0;

        $pdf = Pdf::loadView('pdf.settlement', ['data'=>$data, 'lab'=>KlLabSetting::current()]);
        PdfFont::apply($pdf);
        $pdf->setPaper('A4', 'portrait');
        $who = $data['scope']==='group' ? ($data['group']->name ?? ($data['customer_name'] ?? 'group')) : ($data['customer_name'] ?? 'party');
        $file = 'statement-'.preg_replace('/[^A-Za-z0-9]+/', '-', $who).'-'.$data['range']['from'].'-to-'.$data['range']['to'].'.pdf';
        return $pdf->download($file);
    }

    private function buildSettlement(Request $request): array {
        [$members, $names, $from, $to] = $this->scopeOf($request);

        // Parse optional type_ids filter
        $rawTypeIds = $request->input('type_ids');
        $typeIds = null;
        if ($rawTypeIds !== null && $rawTypeIds !== '' && $rawTypeIds !== 'all') {
            if (is_array($rawTypeIds)) {
                $typeIds = array_values(array_filter(array_map('intval', $rawTypeIds)));
            } else {
                $typeIds = array_values(array_filter(array_map('intval', explode(',', (string)$rawTypeIds))));
            }
        }

        // Query all available report types in scope & date range (unfiltered by type_ids)
        $availableTypes = $this->reportsQuery($members, $names, $from, $to)
            ->whereNotNull('kl_reports.report_type_id')
            ->join('kl_report_types', 'kl_report_types.id', '=', 'kl_reports.report_type_id')
            ->select('kl_report_types.id', 'kl_report_types.name', DB::raw('count(kl_reports.id) as report_count'))
            ->groupBy('kl_report_types.id', 'kl_report_types.name')
            ->orderBy('kl_report_types.name')
            ->get()
            ->map(fn($t) => [
                'id' => (int)$t->id,
                'name' => (string)$t->name,
                'report_count' => (int)$t->report_count,
            ])
            ->values();

        $reportsQuery = $this->reportsQuery($members, $names, $from, $to)
            ->with(['reportType', 'results.parameter'])
            ->when(!empty($typeIds), function($q) use ($typeIds) {
                $q->whereIn('kl_reports.report_type_id', $typeIds);
            })
            ->orderByRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) asc')
            ->orderBy('kl_reports.id', 'asc');

        $reports = $reportsQuery->get();
        $reportIds = $reports->pluck('id');
        $typeNames = KlReportType::pluck('name', 'id');
        $reportsPerType = $reports->groupBy('report_type_id')->map->count();

        // Ensure all invoices exist and their items are synced
        $invoicesMap = [];
        foreach ($reports as $rep) {
            $invoicesMap[$rep->id] = $this->invoiceFor($rep);
        }

        // Calculate Opening Balance before $from date (filtered by type_ids if specified)
        $priorInvoices = $this->invoicesQuery($members, $names)
            ->where(function($q) use ($from) {
                $q->where(function($qq) use ($from) {
                    $qq->whereDate('kl_invoices.created_at', '<', $from);
                })->orWhereHas('report', function($r) use ($from) {
                    $r->whereRaw('COALESCE(kl_reports.sample_date, DATE(kl_reports.created_at)) < ?', [$from]);
                });
            })
            ->when(!empty($typeIds), function($q) use ($typeIds) {
                $q->whereHas('report', function($r) use ($typeIds) {
                    $r->whereIn('kl_reports.report_type_id', $typeIds);
                });
            })
            ->get(['id', 'status', 'total_amount']);

        $openingBalance = 0.0;
        foreach ($priorInvoices as $pInv) {
            if ($pInv->status !== 'paid') {
                $openingBalance += floatval($pInv->total_amount);
            }
        }
        $openingBalance = round($openingBalance, 2);

        // Build Statement Rows (Chronological List for Statement)
        $statementRows = [];
        $sno = 1;

        // 1. Opening Balance row
        $statementRows[] = [
            'sno' => $sno++,
            'date' => null,
            'report_no' => null,
            'sample_name' => null,
            'vehicle_no' => null,
            'params_text' => null,
            'description' => 'O/B',
            'debit' => $openingBalance,
            'credit' => 0.00,
            'type' => 'ob',
            'status' => null,
        ];

        $totalDebit = $openingBalance;
        $totalCredit = 0.00;

        foreach ($reports as $rep) {
            $inv = $invoicesMap[$rep->id] ?? $this->invoiceFor($rep);
            $dateStr = \Carbon\Carbon::parse($rep->sample_date ?? $rep->created_at)->format('d-M-Y');

            $paramParts = [];
            foreach ($rep->results as $res) {
                if ($res->enabled === false || !$res->parameter) continue;
                $val = trim((string)($res->result ?? ''));
                if ($val === '' || $val === '-' || $val === 'null') continue;
                $code = method_exists($res->parameter, 'getShortCode') ? $res->parameter->getShortCode() : ($res->parameter->short_code ?: $res->parameter->name);
                $paramParts[] = $code . ': ' . $val;
            }
            $paramsSummary = implode(', ', $paramParts);
            $desc = $dateStr . ' ' . $paramsSummary;
            if (!empty($rep->vehicle_no)) {
                $desc .= ' (' . $rep->vehicle_no . ')';
            }

            $debit = round(floatval($inv->total_amount), 2);
            $credit = round($inv->status === 'paid' ? floatval($inv->total_amount) : 0.0, 2);
            $totalDebit += $debit;
            $totalCredit += $credit;

            $compName = $rep->party_name ?: ($rep->customer?->company_name ?: ($rep->customer?->name ?: ''));
            $statementRows[] = [
                'sno' => $sno++,
                'date' => $dateStr,
                'report_no' => $rep->report_no,
                'company_name' => $compName,
                'customer_name' => $rep->customer_name ?: $compName,
                'buyer' => trim((string)($rep->buyer ?? '')),
                'seller' => trim((string)($rep->seller ?? '')),
                'sample_name' => $rep->sample_name,
                'vehicle_no' => $rep->vehicle_no,
                'params_text' => $paramsSummary,
                'description' => $desc,
                'debit' => $debit,
                'credit' => $credit,
                'invoice_id' => $inv->id,
                'report_id' => $rep->id,
                'status' => $inv->status,
                'type' => 'report',
            ];
        }

        $raw = DB::table('kl_invoice_items')
            ->join('kl_invoices', 'kl_invoices.id', '=', 'kl_invoice_items.invoice_id')
            ->join('kl_reports', 'kl_reports.id', '=', 'kl_invoices.report_id')
            ->whereIn('kl_reports.id', $reportIds)
            ->groupBy('kl_reports.report_type_id', 'kl_invoice_items.parameter_id', 'kl_invoice_items.name', 'kl_invoice_items.unit')
            ->orderBy('kl_invoice_items.name')
            ->selectRaw('kl_reports.report_type_id, kl_invoice_items.parameter_id, kl_invoice_items.name, kl_invoice_items.unit,
                         SUM(kl_invoice_items.qty) as qty,
                         COUNT(DISTINCT kl_invoices.id) as times,
                         SUM(kl_invoice_items.amount) as amount,
                         ROUND(SUM(kl_invoice_items.amount) / NULLIF(SUM(kl_invoice_items.qty), 0), 2) as rate')
            ->get();

        $grouped = [];
        foreach ($raw as $r) {
            $tid = $r->report_type_id ?: 0;
            $grouped[$tid] = $grouped[$tid] ?? ['report_type_id'=>$tid, 'name'=>$typeNames[$tid] ?? 'Unknown', 'reports'=>(int)($reportsPerType[$tid] ?? 0), 'rows'=>[]];
            $qty = (int)$r->qty;
            $rate = round(floatval($r->rate), 2);
            $amount = round(floatval($r->amount), 2);
            $times = (int)$r->times;
            $grouped[$tid]['rows'][] = [
                'parameter_id' => $r->parameter_id,
                'name' => $r->name,
                'unit' => $r->unit,
                'rate' => $rate,
                'times' => $times,
                'qty' => $qty,
                'amount' => $amount,
            ];
        }
        foreach ($grouped as &$g) $g['subtotal'] = round(collect($g['rows'])->sum('amount'), 2);
        unset($g);
        ksort($grouped);

        $gid = $request->input('group_id');
        $cid = $request->input('customer_id');
        $customer = $cid ? KlCustomer::find($cid) : null;
        $group = $gid ? KlCustomerGroup::find($gid) : null;

        $custName = $customer ? ($customer->company_name ?: $customer->name) : ($group ? $group->name : 'Party');
        $custAddress = $customer ? ($customer->address ?: '') : ($members->pluck('address')->filter()->first() ?: '');
        $custPhone = $customer ? ($customer->phone ?: '') : '';
        $custGstin = $customer ? ($customer->gstin ?: '') : '';

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        $balance = round($totalDebit - $totalCredit, 2);

        $typesLabel = '';
        if (!empty($typeIds) && count($grouped) > 0) {
            $typesLabel = collect($grouped)->pluck('name')->implode(', ');
        }

        return [
            'scope' => $gid ? 'group' : 'party',
            'group' => $group,
            'customer' => $customer,
            'customer_name' => $custName,
            'customer_address' => $custAddress,
            'customer_phone' => $custPhone,
            'customer_gstin' => $custGstin,
            'range' => ['from'=>$from, 'to'=>$to],
            'available_types' => $availableTypes,
            'selected_type_ids' => $typeIds,
            'filter_types_label' => $typesLabel,
            'report_count' => count($reportIds),
            'types' => array_values($grouped),
            'statement_rows' => $statementRows,
            'totals' => [
                'opening_balance' => $openingBalance,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'balance' => $balance,
            ],
            'grand_total' => $totalDebit,
            'balance' => $balance,
        ];
    }

    private function invoiceFor(KlReport $report) : KlInvoice {
        $invoice = $this->ensureInvoice($report);
        if ($invoice->items()->count() === 0) { $invoice->syncItems($report); $invoice->recalcTotals(); }
        $invoice->load('items');
        return $invoice;
    }

    private function ensureInvoice(KlReport $report) : KlInvoice {
        $existing = KlInvoice::where('report_id',$report->id)->first();
        if ($existing) {
            $updated = false;
            if ($report->party_name && $existing->party_name !== $report->party_name) {
                $existing->party_name = $report->party_name;
                $updated = true;
            }
            if ($report->customer_name && $existing->customer_name !== $report->customer_name) {
                $existing->customer_name = $report->customer_name;
                $updated = true;
            }
            if ($updated) {
                $existing->save();
            }
            if ($existing->items()->count() === 0) {
                $existing->syncItems($report);
                $existing->recalcTotals();
            }
            return $existing;
        }
        $lab = KlLabSetting::current();
        $subtotal = $report->results->filter(fn($r) => $r->enabled !== false)->sum(fn($r) => floatval($r->parameter->price ?? 0));
        $gstEnabled = (bool)($lab->gst_enabled ?? true);
        $gstPercent = floatval($lab->default_gst_percent ?? 18);
        $gstAmount = $gstEnabled ? round($subtotal * $gstPercent / 100,2) : 0;
        $invoice = KlInvoice::create([
            'report_id' => $report->id,
            'invoice_no' => KlInvoice::nextNo(),
            'party_name' => $report->party_name,
            'customer_name' => $report->customer_name,
            'subtotal' => $subtotal,
            'gst_percent' => $gstPercent,
            'gst_amount' => $gstAmount,
            'total_amount' => $subtotal + $gstAmount,
            'gst_enabled' => $gstEnabled,
            'status' => 'unpaid',
        ]);
        $invoice->syncItems($report);
        $invoice->recalcTotals();
        return $invoice;
    }

    public function nextCustomNo() {
        return response()->json(['invoice_no' => \App\Models\Kl\KlInvoice::nextCustomNo()]);
    }

    public function updateCustom(Request $request, $id) {
        $invoice = KlInvoice::findOrFail($id);
        $report = $invoice->report;
        $data = $request->validate([
            'invoice_no' => 'sometimes|string|max:50|unique:kl_invoices,invoice_no,'.$invoice->id,
            'party_name' => 'nullable|string|max:255',
            'customer_name' => 'nullable|string|max:255',
            'customer_id' => 'nullable|integer|exists:kl_customers,id',
            'customer_address' => 'nullable|string|max:2000',
            'customer_phone' => 'nullable|string|max:30',
            'customer_email' => 'nullable|email|max:255',
            'customer_gstin' => 'nullable|string|max:30',
            'sample_name' => 'nullable|string|max:255',
            'gst_enabled' => 'sometimes|boolean',
            'gst_percent' => 'sometimes|numeric|min:0|max:100',
            'status' => 'sometimes|in:paid,unpaid,partial',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string|max:255',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.hsn_code' => 'nullable|string|max:50',
            'items.*.rate' => 'required_with:items|numeric|min:0|max:9999999',
            'items.*.qty' => 'required_with:items|integer|min:0|max:99999',
        ]);
        if (array_key_exists('invoice_no', $data) && $data['invoice_no']) {
            $invoice->invoice_no = $data['invoice_no'];
        }
        if (array_key_exists('party_name', $data)) $invoice->party_name = $data['party_name'];
        if (array_key_exists('customer_name', $data)) $invoice->customer_name = $data['customer_name'];
        if (array_key_exists('customer_id', $data)) $invoice->customer_id = $data['customer_id'];
        if (array_key_exists('customer_address', $data)) $invoice->customer_address = $data['customer_address'];
        if (array_key_exists('customer_phone', $data)) $invoice->customer_phone = $data['customer_phone'];
        if (array_key_exists('customer_email', $data)) $invoice->customer_email = $data['customer_email'];
        if (array_key_exists('customer_gstin', $data)) $invoice->customer_gstin = $data['customer_gstin'];
        if (array_key_exists('gst_enabled', $data)) $invoice->gst_enabled = (bool)$data['gst_enabled'];
        if (array_key_exists('gst_percent', $data)) $invoice->gst_percent = $data['gst_percent'];
        if (array_key_exists('status', $data)) $invoice->status = $data['status'];
        $invoice->save();

        if ($report) {
            if (array_key_exists('party_name', $data)) $report->party_name = $data['party_name'];
            if (array_key_exists('customer_name', $data)) $report->customer_name = $data['customer_name'];
            if (array_key_exists('sample_name', $data)) $report->sample_name = $data['sample_name'];
            $report->save();
        }

        if (isset($data['items'])) {
            $invoice->items()->delete();
            $order = 0;
            foreach ($data['items'] as $it) {
                $order++;
                $rate = round(floatval($it['rate'] ?? 0), 2);
                $qty = max(0, (int)($it['qty'] ?? 0));
                \App\Models\Kl\KlInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'parameter_id' => null,
                    'name' => $it['name'],
                    'unit' => $it['unit'] ?? null,
                    'hsn_code' => $it['hsn_code'] ?? null,
                    'rate' => $rate,
                    'qty' => $qty,
                    'amount' => round($rate * $qty, 2),
                    'display_order' => $order,
                ]);
            }
            $invoice->recalcTotals();
        } else {
            $invoice->recalcTotals();
        }
        return response()->json($invoice->fresh('items'));
    }

    public function destroyCustom(Request $request, $id) {
        $invoice = KlInvoice::findOrFail($id);
        if ($invoice->report) {
            $invoice->report->delete();
        }
        $invoice->delete();
        return response()->json(['message' => 'Deleted']);
    }
    public function storeCustom(Request $request) {
        $user = $this->resolveUser($request);
        if ($user && method_exists($user, 'isAdmin') && !($user->isAdmin() || $user->isSuperAdmin()) && method_exists($user, 'hasPermission') && !$user->hasPermission('invoices')) {
            return response()->json(['message'=>'Admin or Invoice permission required'], 403);
        }
        $data = $request->validate([
            'invoice_no' => 'nullable|string|max:50|unique:kl_invoices,invoice_no',
            'party_name' => 'nullable|string|max:255',
            'customer_name' => 'nullable|string|max:255',
            'customer_id' => 'nullable|integer|exists:kl_customers,id',
            'customer_address' => 'nullable|string|max:2000',
            'customer_phone' => 'nullable|string|max:30',
            'customer_email' => 'nullable|email|max:255',
            'customer_gstin' => 'nullable|string|max:30',
            'sample_name' => 'nullable|string|max:255',
            'gst_enabled' => 'sometimes|boolean',
            'gst_percent' => 'sometimes|numeric|min:0|max:100',
            'status' => 'sometimes|in:paid,unpaid,partial',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string|max:255',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.hsn_code' => 'nullable|string|max:50',
            'items.*.rate' => 'required_with:items|numeric|min:0|max:9999999',
            'items.*.qty' => 'required_with:items|integer|min:0|max:99999',
        ]);
        $rt = KlReportType::firstOrCreate(['name'=>'Custom Invoice'], ['title'=>'INVOICE','active'=>true]);
        $report = KlReport::create([
            'report_no' => 'TMP-' . uniqid(),
            'report_type_id' => $rt->id,
            'party_name' => $data['party_name'] ?? ($data['customer_name'] ?? null),
            'customer_name' => $data['customer_name'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'address' => $data['customer_address'] ?? null,
            'sample_name' => $data['sample_name'] ?? null,
            'status' => 'draft',
        ]);
        $lab = KlLabSetting::current();
        $gstenabled = array_key_exists('gst_enabled', $data) ? (bool)$data['gst_enabled'] : (bool)($lab->gst_enabled ?? true);
        $gstpercent = $data['gst_percent'] ?? ($lab->default_gst_percent ?? 18);
        $partyname = $data['party_name'] ?? ($data['customer_name'] ?? null);
        $invoice = KlInvoice::create([
            'report_id' => $report->id,
            'invoice_no' => ($data['invoice_no'] ?? null) ?: KlInvoice::nextCustomNo(),
            'party_name' => $partyname,
            'customer_name' => $data['customer_name'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'customer_address' => $data['customer_address'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'customer_gstin' => $data['customer_gstin'] ?? null,
            'subtotal' => 0,
            'gst_percent' => $gstpercent,
            'gst_amount' => 0,
            'total_amount' => 0,
            'gst_enabled' => $gstenabled,
            'status' => $data['status'] ?? 'unpaid',
            'is_custom' => true,
        ]);
        $order = 0;
        foreach (($data['items'] ?? []) as $it) {
            $order++;
            $rate = round(floatval($it['rate'] ?? 0), 2);
            $qty = max(0, (int)($it['qty'] ?? 0));
            KlInvoiceItem::create([
                'invoice_id' => $invoice->id,
                'parameter_id' => null,
                'name' => $it['name'],
                'unit' => $it['unit'] ?? null,
                'hsn_code' => $it['hsn_code'] ?? null,
                'rate' => $rate,
                'qty' => $qty,
                'amount' => round($rate * $qty, 2),
                'display_order' => $order,
            ]);
        }
        $invoice->recalcTotals();
        $report->report_no = $invoice->invoice_no;
        $report->party_name = $invoice->party_name;
        $report->customer_name = $invoice->customer_name;
        $report->save();
        return response()->json($invoice->fresh('items'), 201);
    }
}
