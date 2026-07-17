<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return view('branches.index');
    }

    public function data()
    {
        $branches = Branch::latest()->get();

        return response()->json([
            'branches' => $branches
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_name' => 'required|string|max:255|unique:branches,branch_name',
            'address' => 'nullable|string|max:255',
        ]);

        $branch = Branch::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Branch added successfully.',
            'branch' => $branch
        ]);
    }

    public function show(Branch $branch)
    {
        return response()->json($branch);
    }

    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'branch_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branches', 'branch_name')->ignore($branch->id),
            ],
            'address' => 'nullable|string|max:255',
        ]);

        $branch->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Branch updated successfully.',
            'branch' => $branch
        ]);
    }

    public function destroy($id)
    {
        $branch = Branch::find($id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found or already deleted.'
            ], 404);
        }

        if ($branch->assets()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to delete. This branch is already assigned to one or more assets.'
            ], 400);
        }

        $branch->delete();

        return response()->json([
            'success' => true,
            'message' => 'Branch deleted successfully.'
        ]);
    }
}