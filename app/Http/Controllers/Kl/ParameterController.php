<?php

namespace App\Http\Controllers\Kl;

use App\Http\Controllers\Controller;
use App\Models\Kl\KlParameter;
use App\Models\Kl\KlReportType;
use Illuminate\Http\Request;

class ParameterController extends Controller
{
    public function index(Request $request)
    {
        $q = KlParameter::with('reportType');
        if ($request->report_type_id) $q->where('report_type_id', $request->report_type_id);
        if ($request->has('active')) $q->where('active', $request->boolean('active'));
        return response()->json($q->orderBy('display_order')->get());
    }

    public function byType($typeId)
    {
        $type = KlReportType::findOrFail($typeId);
        return response()->json($type->activeParameters()->get());
    }

    public function store(Request $request)
    {
        if (!($request->user()->isAdmin() || $request->user()->isSuperAdmin())) return response()->json(['message'=>'Forbidden'], 403);
        $data = $request->validate([
            'report_type_id'=>'required|integer',
            'name'=>'required',
            'short_code'=>'nullable|string|max:50',
            'unit'=>'nullable|string',
            'specification'=>'nullable|string',
            'price'=>'nullable|numeric|min:0|max:999999',
            'hsn_code'=>'nullable|string|max:20',
            'display_order'=>'nullable|integer',
            'active'=>'boolean'
        ]);
        if (!KlReportType::whereKey($data['report_type_id'])->exists()) {
            return response()->json(['message'=>'The selected report type id is invalid.', 'errors'=>['report_type_id'=>['The selected report type id is invalid.']]], 422);
        }
        $data['display_order'] = $data['display_order'] ?? (KlParameter::where('report_type_id',$data['report_type_id'])->max('display_order')+1);
        $param = KlParameter::create($data);
        return response()->json($param, 201);
    }

    public function update(Request $request, $id)
    {
        if (!($request->user()->isAdmin() || $request->user()->isSuperAdmin())) return response()->json(['message'=>'Forbidden'], 403);
        $param = KlParameter::findOrFail($id);
        $data = $request->validate([
            'name'=>'sometimes|required',
            'short_code'=>'sometimes|nullable|string|max:50',
            'unit'=>'nullable|string',
            'specification'=>'nullable|string',
            'price'=>'sometimes|nullable|numeric|min:0|max:999999',
            'hsn_code'=>'sometimes|nullable|string|max:20',
            'display_order'=>'nullable|integer',
            'active'=>'boolean'
        ]);
        $param->update($data);
        return response()->json($param);
    }

    public function destroy(Request $request, $id)
    {
        if (!($request->user()->isAdmin() || $request->user()->isSuperAdmin())) return response()->json(['message'=>'Forbidden'], 403);
        $param = KlParameter::withTrashed()->findOrFail($id);
        if ($param->trashed()) {
            return response()->json(['message'=>'Already removed from this type'], 422);
        }
        $mapped = \App\Models\Kl\KlReportResult::where('parameter_id', $param->id)->exists();
        $param->delete();
        return response()->json([
            'message' => $mapped
                ? 'Removed from this type — old reports keep their row'
                : 'Deleted',
            'parameter' => $param,
        ]);
    }
}
