<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class AssetAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        // Current assignments based on assets.employee_id.
        Asset::query()
            ->whereNotNull('employee_id')
            ->get()
            ->each(function (Asset $asset) {
                AssetAssignment::updateOrCreate(
                    [
                        'asset_id' => $asset->id,
                        'employee_id' => $asset->employee_id,
                        'returned_at' => null,
                    ],
                    [
                        'assigned_at' => $asset->purchase_date ?? now()->subMonths(3),
                        'return_reason' => null,
                        'notes' => 'Current assignment created by AssetAssignmentSeeder.',
                    ]
                );
            });

        // Historical assignment for resigned employee EMP-009.
        $asset = Asset::where('asset_code', 'RS8-LAPTOP-001')->first();
        $employee = Employee::where('employee_no', 'EMP-009')->first();

        if ($asset && $employee) {
            AssetAssignment::updateOrCreate(
                [
                    'asset_id' => $asset->id,
                    'employee_id' => $employee->id,
                    'assigned_at' => '2025-06-01 08:00:00',
                ],
                [
                    'returned_at' => '2026-07-11 17:00:00',
                    'return_reason' => 'Employee resigned',
                    'notes' => 'Historical assignment retained for audit purposes.',
                ]
            );
        }

        // Historical assignment for resigned employee EMP-010.
        $asset = Asset::where('asset_code', 'RS8-PC-002')->first();
        $employee = Employee::where('employee_no', 'EMP-010')->first();

        if ($asset && $employee) {
            AssetAssignment::updateOrCreate(
                [
                    'asset_id' => $asset->id,
                    'employee_id' => $employee->id,
                    'assigned_at' => '2025-09-15 08:00:00',
                ],
                [
                    'returned_at' => '2026-07-10 17:00:00',
                    'return_reason' => 'Employee resigned',
                    'notes' => 'Asset was returned and is now available.',
                ]
            );
        }
    }
}
