<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetSpecification;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Employee;
use App\Models\SpecificationType;
use F9WebLtd\QrCode\Facades\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index()
    {
        $assets = Asset::with(['category', 'branch', 'employee', 'specifications.type'])
            ->latest()
            ->get();

        $categories = Category::orderBy('category_name')->get();
        $branches = Branch::orderBy('branch_name')->get();
        $employees = Employee::active()->orderBy('fullname')->get();

        return view('assets.index', compact(
            'assets',
            'categories',
            'branches',
            'employees'
        ));
    }

    public function data()
    {
        $assets = Asset::with(['category', 'branch', 'employee', 'specifications.type'])
            ->latest()
            ->get();

        return response()->json([
            'assets' => $assets,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'employee_id' => [
                'nullable',
                Rule::exists('employees', 'id')->where(fn ($query) => $query->where('employment_status', 'Active')),
            ],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_start' => ['nullable', 'date'],
            'warranty_end' => ['nullable', 'date', 'after_or_equal:warranty_start'],
            'status' => [
                'required',
                'in:Available,Assigned,Under Maintenance,Defective,Disposed',
            ],
            'remarks' => ['nullable', 'string'],
            'specifications' => ['nullable', 'array'],
            'specifications.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $specifications = $validated['specifications'] ?? [];
        unset($validated['specifications']);
        $validated = $this->synchronizeAssignmentStatus($validated);
        $this->validateRequiredSpecifications($validated['category_id'], $specifications);

        $asset = DB::transaction(function () use ($validated, $specifications) {
            /*
             * Lock the selected category row while generating the next code.
             * This prevents two simultaneous requests from receiving the same
             * asset code.
             */
            $category = Category::query()
                ->whereKey($validated['category_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $validated['asset_code'] = $this->generateAssetCode($category);

            $asset = Asset::create($validated);
            $this->syncSpecifications($asset, $validated['category_id'], $specifications);

            if (! empty($asset->employee_id)) {
                AssetAssignment::create([
                    'asset_id' => $asset->id,
                    'employee_id' => $asset->employee_id,
                    'assigned_at' => now(),
                ]);
            }

            return $asset;
        }, 3);

        return response()->json([
            'success' => true,
            'message' => "Asset added successfully. Code: {$asset->asset_code}",
            'asset' => $asset->load(['category', 'branch', 'employee', 'specifications.type', 'assignmentHistory.employee']),
        ]);
    }

    public function show(Asset $asset)
    {
        return response()->json(
            $asset->load(['category', 'branch', 'employee', 'specifications.type', 'assignmentHistory.employee'])
        );
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'employee_id' => [
                'nullable',
                Rule::exists('employees', 'id')->where(fn ($query) => $query->where('employment_status', 'Active')),
            ],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_start' => ['nullable', 'date'],
            'warranty_end' => ['nullable', 'date', 'after_or_equal:warranty_start'],
            'status' => [
                'required',
                'in:Available,Assigned,Under Maintenance,Defective,Disposed',
            ],
            'remarks' => ['nullable', 'string'],
            'specifications' => ['nullable', 'array'],
            'specifications.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $specifications = $validated['specifications'] ?? [];
        unset($validated['specifications']);
        $validated = $this->synchronizeAssignmentStatus($validated);
        $this->validateRequiredSpecifications($validated['category_id'], $specifications);

        DB::transaction(function () use ($asset, $validated, $specifications) {

            $oldEmployeeId = $asset->employee_id;
            $newEmployeeId = $validated['employee_id'] ?? null;

            if ((string)$oldEmployeeId !== (string)$newEmployeeId) {

                if ($oldEmployeeId) {
                    AssetAssignment::where('asset_id', $asset->id)
                        ->where('employee_id', $oldEmployeeId)
                        ->whereNull('returned_at')
                        ->latest('assigned_at')
                        ->first()?->update([
                        'returned_at' => now(),
                        'return_reason' => $newEmployeeId
                            ? 'Reassigned to another employee'
                            : 'Returned / unassigned',
                    ]);
        }

                if ($newEmployeeId) {
                    AssetAssignment::create([
                        'asset_id' => $asset->id,
                        'employee_id' => $newEmployeeId,
                        'assigned_at' => now(),
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Regenerate Asset Code kapag nagbago ang Category
            |--------------------------------------------------------------------------
            */

            if ($asset->category_id != $validated['category_id']) {

                $category = Category::whereKey($validated['category_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $validated['asset_code'] = $this->generateAssetCode($category);
            }

            $asset->update($validated);
            $this->syncSpecifications($asset, $validated['category_id'], $specifications);

        });

        return response()->json([
            'success' => true,
            'message' => 'Asset updated successfully.',
            'asset' => $asset->fresh(['category', 'branch', 'employee', 'specifications.type', 'assignmentHistory.employee']),
        ]);
    }

    public function categorySpecifications(Category $category)
    {
        return response()->json([
            'specifications' => $category->specificationTypes()
                ->get(['id', 'name', 'input_type', 'placeholder', 'is_required', 'sort_order']),
        ]);
    }

    public function destroy($id)
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return response()->json([
                'success' => false,
                'message' => 'Asset not found or already deleted.',
            ], 404);
        }

        $asset->delete();

        return response()->json([
            'success' => true,
            'message' => 'Asset deleted successfully.',
        ]);
    }

    public function qr(Asset $asset)
    {
        $url = route('assets.scan', $asset->id);

        return response(
            QrCode::size(250)->generate($url)
        )->header('Content-Type', 'image/svg+xml');
    }

    public function scan(Asset $asset)
    {
        $asset->load(['category', 'branch', 'employee', 'specifications.type']);

        return view('assets.scan', compact('asset'));
    }

    public function qrPrint(Asset $asset)
    {
        $asset->load(['category', 'branch', 'employee', 'specifications.type']);

        $url = route('assets.scan', $asset->id);
        $qrCode = QrCode::size(180)->generate($url);

        return view('assets.qr-print', compact('asset', 'qrCode'));
    }


    private function validateRequiredSpecifications(int $categoryId, array $values): void
    {
        $requiredTypes = SpecificationType::where('category_id', $categoryId)
            ->where('is_required', true)
            ->get();

        $errors = [];
        foreach ($requiredTypes as $type) {
            if (blank($values[$type->id] ?? null)) {
                $errors["specifications.{$type->id}"] = ["The {$type->name} specification is required."];
            }
        }

        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }

    private function syncSpecifications(Asset $asset, int $categoryId, array $values): void
    {
        $allowedTypeIds = SpecificationType::where('category_id', $categoryId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $asset->specifications()
            ->whereNotIn('specification_type_id', $allowedTypeIds)
            ->delete();

        foreach ($allowedTypeIds as $typeId) {
            $value = trim((string) ($values[$typeId] ?? ''));

            if ($value === '') {
                $asset->specifications()
                    ->where('specification_type_id', $typeId)
                    ->delete();
                continue;
            }

            AssetSpecification::updateOrCreate(
                [
                    'asset_id' => $asset->id,
                    'specification_type_id' => $typeId,
                ],
                ['value' => $value]
            );
        }
    }

    /**
     * Keep employee assignment and the normal Available/Assigned statuses
     * consistent. Maintenance/Defective/Disposed remain explicit operational
     * statuses and are not overwritten.
     */
    private function synchronizeAssignmentStatus(array $validated): array
    {
        $status = $validated['status'] ?? null;

        if (in_array($status, ['Available', 'Assigned'], true)) {
            $validated['status'] = empty($validated['employee_id'])
                ? 'Available'
                : 'Assigned';
        }

        return $validated;
    }

    private function generateAssetCode(Category $category): string
    {
        $categorySegment = Str::of($category->category_name)
            ->ascii()
            ->upper()
            ->replaceMatches('/[^A-Z0-9]+/', '-')
            ->trim('-')
            ->value();

        if ($categorySegment === '') {
            $categorySegment = 'ASSET';
        }

        $prefix = "RS8-{$categorySegment}-";

        $lastNumber = Asset::where('asset_code', 'like', $prefix.'%')
            ->selectRaw("
            MAX(
                CAST(
                    SUBSTRING(asset_code, ?)
                    AS UNSIGNED
                )
            ) as last_no
        ", [strlen($prefix)+1])
            ->value('last_no');

        $next = ($lastNumber ?? 0) + 1;

        return $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);
    }
}