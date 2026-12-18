<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->scopeCompany(Account::query());

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            });
        }

        $accounts = $query->orderBy('type')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $request->boolean('all') ? $accounts : $accounts,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:40',
            'type' => 'required|in:cash,bank,income,expense,party',
            'opening_balance' => 'nullable|numeric',
            'status' => 'nullable|in:active,inactive',
        ]);

        $data['company_id'] = $this->activeCompanyId();
        $data['branch_id'] = $request->input('branch_id');
        if (empty($data['code'])) {
            $data['code'] = strtoupper(substr($data['type'], 0, 3)) . '-' . random_int(100, 999);
        }

        $account = Account::create($data);

        return response()->json(['success' => true, 'message' => 'Account created', 'data' => $account], 201);
    }

    public function update(Request $request, Account $account)
    {
        $this->guardCompanyOwnership($account);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'code' => 'nullable|string|max:40',
            'type' => 'sometimes|required|in:cash,bank,income,expense,party',
            'opening_balance' => 'nullable|numeric',
            'status' => 'nullable|in:active,inactive',
        ]);

        $account->update($data);

        return response()->json(['success' => true, 'message' => 'Account updated', 'data' => $account->fresh()]);
    }

    public function destroy(Account $account)
    {
        $this->guardCompanyOwnership($account);
        AccountTransaction::where('account_id', $account->id)->delete();
        $account->delete();

        return response()->json(['success' => true, 'message' => 'Account deleted']);
    }

    public function summary(Request $request)
    {
        $accounts = $this->scopeCompany(Account::query())->where('status', 'active')->get();
        $txnQuery = $this->scopeCompany(AccountTransaction::query());

        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        $monthReceipts = (clone $txnQuery)->where('txn_type', 'credit')
            ->whereBetween('txn_date', [$monthStart, $monthEnd])->sum('amount');
        $monthPayments = (clone $txnQuery)->where('txn_type', 'debit')
            ->whereBetween('txn_date', [$monthStart, $monthEnd])->sum('amount');

        $totalReceipts = (clone $txnQuery)->where('txn_type', 'credit')->sum('amount');
        $totalPayments = (clone $txnQuery)->where('txn_type', 'debit')->sum('amount');

        $cashBalance = $accounts->where('type', 'cash')->sum(fn ($a) => $a->balance);
        $bankBalance = $accounts->where('type', 'bank')->sum(fn ($a) => $a->balance);

        // Last 6 months chart
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = Carbon::now()->subMonths($i)->startOfMonth();
            $end = Carbon::now()->subMonths($i)->endOfMonth();
            $trend[] = [
                'label' => $start->format('M'),
                'credit' => (float) (clone $txnQuery)->where('txn_type', 'credit')->whereBetween('txn_date', [$start->toDateString(), $end->toDateString()])->sum('amount'),
                'debit' => (float) (clone $txnQuery)->where('txn_type', 'debit')->whereBetween('txn_date', [$start->toDateString(), $end->toDateString()])->sum('amount'),
            ];
        }

        // Type-wise totals
        $byType = [];
        foreach (['income', 'expense', 'party'] as $type) {
            $byType[$type] = (float) $accounts->where('type', $type)->sum(fn ($a) => $a->balance);
        }

        $recent = $this->scopeCompany(AccountTransaction::query())
            ->with('account:id,name,type')
            ->orderByDesc('txn_date')->orderByDesc('id')
            ->limit(8)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_receipts' => (float) $totalReceipts,
                'total_payments' => (float) $totalPayments,
                'month_receipts' => (float) $monthReceipts,
                'month_payments' => (float) $monthPayments,
                'net_balance' => round($cashBalance + $bankBalance, 2),
                'cash_balance' => round($cashBalance, 2),
                'bank_balance' => round($bankBalance, 2),
                'accounts_count' => $accounts->count(),
                'by_type' => $byType,
                'trend' => $trend,
                'recent_transactions' => $recent,
            ],
        ]);
    }

    public function transactions(Request $request)
    {
        $query = $this->scopeCompany(AccountTransaction::query())->with('account:id,name,type');

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('txn_type') && $request->txn_type !== 'all') {
            $query->where('txn_type', $request->txn_type);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('txn_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('txn_date', '<=', $request->to_date);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('description', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%")
                    ->orWhere('reference_no', 'like', "%{$term}%");
            });
        }

        $transactions = $query->orderByDesc('txn_date')->orderByDesc('id')
            ->paginate($request->get('per_page', 15));

        return response()->json(['success' => true, 'data' => $transactions]);
    }

    public function storeTransaction(Request $request)
    {
        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'txn_date' => 'required|date',
            'txn_type' => 'required|in:credit,debit',
            'category' => 'nullable|string|max:80',
            'reference_no' => 'nullable|string|max:80',
            'payment_mode' => 'nullable|in:cash,bank,upi,cheque',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $account = Account::findOrFail($data['account_id']);
        $this->guardCompanyOwnership($account);

        $data['company_id'] = $this->activeCompanyId();
        $data['branch_id'] = $request->input('branch_id');
        $data['created_by'] = $request->user()?->id;

        $txn = AccountTransaction::create($data)->load('account:id,name,type');

        return response()->json(['success' => true, 'message' => 'Transaction saved', 'data' => $txn], 201);
    }

    public function destroyTransaction(AccountTransaction $transaction)
    {
        $this->guardCompanyOwnership($transaction);
        $transaction->delete();

        return response()->json(['success' => true, 'message' => 'Transaction deleted']);
    }
}
