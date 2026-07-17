<?php

namespace App\Http\Controllers;

use App\Models\AssetAssignment;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        return view('employees.index', [
            'departments' => Department::orderBy('department_name')->get(),
            'positions' => Position::orderBy('position_name')->get(),
        ]);
    }

    public function data()
    {
        $employees = Employee::with(['department', 'position'])
            ->withCount('assets')
            ->latest()
            ->get();

        return response()->json(['employees' => $employees]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $validated['employment_status'] = $validated['employment_status'] ?? 'Active';

        if ($validated['employment_status'] === 'Active') {
            $validated['resignation_date'] = null;
        }

        $employee = Employee::create($validated)->load(['department', 'position']);

        return response()->json([
            'success' => true,
            'message' => 'Employee added successfully.',
            'employee' => $employee,
        ]);
    }

    public function show(Employee $employee)
    {
        return response()->json(
            $employee->load(['department', 'position'])
                ->loadCount('assets')
        );
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate($this->rules($employee));
        $oldStatus = $employee->employment_status ?? 'Active';
        $newStatus = $validated['employment_status'] ?? 'Active';

        if ($newStatus === 'Active') {
            $validated['resignation_date'] = null;
        }

        DB::transaction(function () use ($employee, $validated, $oldStatus, $newStatus) {
            $employee->update($validated);

            if ($oldStatus !== 'Resigned' && $newStatus === 'Resigned') {
                $returnedAt = now();
                $reason = 'Employee resigned';

                $assets = $employee->assets()->lockForUpdate()->get();

                foreach ($assets as $asset) {
                    $activeAssignment = AssetAssignment::query()
                        ->where('asset_id', $asset->id)
                        ->where('employee_id', $employee->id)
                        ->whereNull('returned_at')
                        ->latest('assigned_at')
                        ->first();

                    if (! $activeAssignment) {
                        $activeAssignment = AssetAssignment::create([
                            'asset_id' => $asset->id,
                            'employee_id' => $employee->id,
                            'assigned_at' => $asset->updated_at ?? $asset->created_at ?? now(),
                        ]);
                    }

                    $activeAssignment->update([
                        'returned_at' => $returnedAt,
                        'return_reason' => $reason,
                    ]);

                    $asset->employee_id = null;

                    if (in_array($asset->status, ['Assigned', 'Available'], true)) {
                        $asset->status = 'Available';
                    }

                    $asset->save();
                }
            }
        });

        $released = $oldStatus !== 'Resigned' && $newStatus === 'Resigned';

        return response()->json([
            'success' => true,
            'message' => $released
                ? 'Employee marked as resigned. Current assets were returned and are now available.'
                : 'Employee updated successfully.',
            'employee' => $employee->fresh(['department', 'position'])->loadCount('assets'),
        ]);
    }

    public function destroy($id)
    {
        $employee = Employee::find($id);

        if (! $employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found or already deleted.',
            ], 404);
        }

        if ($employee->assets()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to delete. This employee still has current assigned assets. Mark the employee as Resigned first so the assets are returned properly.',
            ], 422);
        }

        if ($employee->assetAssignments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to delete because this employee has asset assignment history. Keep the employee record for audit purposes.',
            ], 422);
        }

        $employee->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee deleted successfully.',
        ]);
    }

    private function rules(?Employee $employee = null): array
    {
        return [
            'employee_no' => [
                'required', 'string', 'max:100',
                Rule::unique('employees', 'employee_no')->ignore($employee?->id),
            ],
            'fullname' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'employment_status' => ['required', Rule::in(['Active', 'Resigned'])],
            'resignation_date' => [
                Rule::requiredIf(fn () => request('employment_status') === 'Resigned'),
                'nullable',
                'date',
            ],
        ];
    }
}
