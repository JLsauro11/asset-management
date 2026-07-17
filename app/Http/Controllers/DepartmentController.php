<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index() { return view('departments.index'); }

    public function data()
    {
        return response()->json(['departments' => Department::withCount('employees')->orderBy('department_name')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_name' => 'required|string|max:255|unique:departments,department_name',
        ]);
        Department::create($validated);
        return response()->json(['success' => true, 'message' => 'Department added successfully.']);
    }

    public function show(Department $department) { return response()->json($department); }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'department_name' => ['required','string','max:255',Rule::unique('departments','department_name')->ignore($department->id)],
        ]);
        $department->update($validated);
        return response()->json(['success' => true, 'message' => 'Department updated successfully.']);
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->exists()) {
            return response()->json(['success' => false, 'message' => 'Unable to delete. This department is assigned to one or more employees.'], 422);
        }
        $department->delete();
        return response()->json(['success' => true, 'message' => 'Department deleted successfully.']);
    }
}
