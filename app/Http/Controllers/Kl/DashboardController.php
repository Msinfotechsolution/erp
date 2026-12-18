<?php

namespace App\Http\Controllers\Kl;

use App\Http\Controllers\Controller;
use App\Models\Kl\KlReport;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $query = KlReport::query();
        if (!empty($validated['from'])) {
            $query->where('created_at', '>=', \Carbon\Carbon::parse($validated['from'])->startOfDay());
        }
        if (!empty($validated['to'])) {
            $query->where('created_at', '<=', \Carbon\Carbon::parse($validated['to'])->endOfDay());
        }

        $total = (clone $query)->count();
        $today = KlReport::whereDate('created_at', now()->toDateString())->count();
        $month = KlReport::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $recent = $query->with(['reportType','creator'])->latest()->take(10)->get();
        return response()->json([
            'metrics'=>[
                'total_reports'=>$total,
                'today_reports'=>$today,
                'month_reports'=>$month,
            ],
            'recent_reports'=>$recent
        ]);
    }
}
