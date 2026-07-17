<?php

namespace App\Http\Controllers;

use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function index() { return view('positions.index'); }

    public function data()
    {
        return response()->json(['positions' => Position::withCount('employees')->orderBy('position_name')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'position_name' => 'required|string|max:255|unique:positions,position_name',
        ]);
        Position::create($validated);
        return response()->json(['success' => true, 'message' => 'Position added successfully.']);
    }

    public function show(Position $position) { return response()->json($position); }

    public function update(Request $request, Position $position)
    {
        $validated = $request->validate([
            'position_name' => ['required','string','max:255',Rule::unique('positions','position_name')->ignore($position->id)],
        ]);
        $position->update($validated);
        return response()->json(['success' => true, 'message' => 'Position updated successfully.']);
    }

    public function destroy(Position $position)
    {
        if ($position->employees()->exists()) {
            return response()->json(['success' => false, 'message' => 'Unable to delete. This position is assigned to one or more employees.'], 422);
        }
        $position->delete();
        return response()->json(['success' => true, 'message' => 'Position deleted successfully.']);
    }
}
