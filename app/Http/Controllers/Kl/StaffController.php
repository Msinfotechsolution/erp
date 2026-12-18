<?php

namespace App\Http\Controllers\Kl;

use App\Http\Controllers\Controller;
use App\Models\LabStaff;
use Illuminate\Http\Request;

// Lab staff team for the Krishilab-style Lab Reports module.
// Uses the ERP lab_staff table so it stays inside the Chendur Foods ERP.
class StaffController extends Controller
{
    private function canManage(Request $request): bool
    {
        $u = $request->user();
        return $u && ($u->isAdmin() || $u->isSuperAdmin());
    }

    private function shape(LabStaff $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'email' => $s->email,
            'phone' => $s->phone,
            'role' => $s->role ?: 'staff',
            'status' => $s->status ?: 'active',
            'permissions' => [],
        ];
    }

    public function index(Request $request)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        $rows = LabStaff::orderByDesc('id')->get()->map(fn ($s) => $this->shape($s))->values();
        return response()->json($rows);
    }

    public function show(Request $request, $id)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        return response()->json($this->shape(LabStaff::findOrFail($id)));
    }

    public function store(Request $request)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:lab_staff,email',
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|string|max:40',
            'status' => 'sometimes|in:active,inactive',
            'phone' => 'nullable|string|max:30',
        ]);
        $s = LabStaff::create([
            'company_id' => $request->user()->company_id ?? null,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'staff',
            'status' => $data['status'] ?? 'active',
        ]);
        return response()->json($this->shape($s), 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        $s = LabStaff::findOrFail($id);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'nullable|email|max:255|unique:lab_staff,email,' . $s->id,
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|string|max:40',
            'status' => 'sometimes|in:active,inactive',
            'phone' => 'nullable|string|max:30',
        ]);
        unset($data['password']);
        $s->update($data);
        return response()->json($this->shape($s));
    }

    public function updateStatus(Request $request, $id)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        $s = LabStaff::findOrFail($id);
        $data = $request->validate(['status' => 'required|in:active,inactive']);
        $s->update($data);
        return response()->json($this->shape($s));
    }

    public function destroy(Request $request, $id)
    {
        if (! $this->canManage($request)) return response()->json(['message' => 'Forbidden'], 403);
        LabStaff::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
