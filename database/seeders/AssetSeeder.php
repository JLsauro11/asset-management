<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = [
            [
                'asset_code' => 'RS8-LAPTOP-001',
                'category' => 'Laptop',
                'branch' => 'Main Office',
                'employee_no' => 'EMP-001',
                'brand' => 'ASUS',
                'model' => 'VivoBook 15',
                'serial_number' => 'ASUS-VB15-001',
                'purchase_date' => '2025-01-15',
                'warranty_start' => '2025-01-15',
                'warranty_end' => '2027-01-15',
                'status' => 'Assigned',
                'remarks' => 'Primary laptop of the IT Specialist.',
            ],
            [
                'asset_code' => 'RS8-LAPTOP-002',
                'category' => 'Laptop',
                'branch' => 'Main Office',
                'employee_no' => 'EMP-003',
                'brand' => 'Lenovo',
                'model' => 'ThinkPad E14',
                'serial_number' => 'LEN-E14-002',
                'purchase_date' => '2025-03-10',
                'warranty_start' => '2025-03-10',
                'warranty_end' => '2028-03-10',
                'status' => 'Assigned',
                'remarks' => 'Finance department laptop.',
            ],
            [
                'asset_code' => 'RS8-PC-001',
                'category' => 'PC',
                'branch' => 'Main Office',
                'employee_no' => 'EMP-002',
                'brand' => 'Dell',
                'model' => 'OptiPlex 7010',
                'serial_number' => 'DELL-OPT-001',
                'purchase_date' => '2024-08-05',
                'warranty_start' => '2024-08-05',
                'warranty_end' => '2027-08-05',
                'status' => 'Assigned',
                'remarks' => 'HR workstation.',
            ],
            [
                'asset_code' => 'RS8-PC-002',
                'category' => 'PC',
                'branch' => 'Branch 1',
                'employee_no' => null,
                'brand' => 'HP',
                'model' => 'ProDesk 400 G9',
                'serial_number' => 'HP-PD400-002',
                'purchase_date' => '2025-05-20',
                'warranty_start' => '2025-05-20',
                'warranty_end' => '2028-05-20',
                'status' => 'Available',
                'remarks' => 'Available for reassignment.',
            ],
            [
                'asset_code' => 'RS8-MONITOR-001',
                'category' => 'Monitor',
                'branch' => 'Main Office',
                'employee_no' => 'EMP-001',
                'brand' => 'Samsung',
                'model' => 'S24R350',
                'serial_number' => 'SAM-S24-001',
                'purchase_date' => '2024-09-18',
                'warranty_start' => '2024-09-18',
                'warranty_end' => '2026-09-18',
                'status' => 'Assigned',
                'remarks' => 'Secondary display for IT.',
            ],
            [
                'asset_code' => 'RS8-PRINTER-001',
                'category' => 'Printer',
                'branch' => 'Main Office',
                'employee_no' => null,
                'brand' => 'Epson',
                'model' => 'L5290',
                'serial_number' => 'EPS-L5290-001',
                'purchase_date' => '2024-04-12',
                'warranty_start' => '2024-04-12',
                'warranty_end' => '2025-04-12',
                'status' => 'Under Maintenance',
                'remarks' => 'For print-head cleaning and inspection.',
            ],
            [
                'asset_code' => 'RS8-CCTV-001',
                'category' => 'CCTV',
                'branch' => 'Branch 1',
                'employee_no' => null,
                'brand' => 'Hikvision',
                'model' => 'DS-2CD1023G0',
                'serial_number' => 'HIK-CCTV-001',
                'purchase_date' => '2023-11-01',
                'warranty_start' => '2023-11-01',
                'warranty_end' => '2025-11-01',
                'status' => 'Available',
                'remarks' => 'Installed as a branch facility asset.',
            ],
            [
                'asset_code' => 'RS8-ROUTER-001',
                'category' => 'Router',
                'branch' => 'Main Office',
                'employee_no' => null,
                'brand' => 'TP-Link',
                'model' => 'ER605',
                'serial_number' => 'TPL-ER605-001',
                'purchase_date' => '2024-02-14',
                'warranty_start' => '2024-02-14',
                'warranty_end' => '2026-02-14',
                'status' => 'Available',
                'remarks' => 'Main office network equipment.',
            ],
            [
                'asset_code' => 'RS8-UPS-001',
                'category' => 'UPS',
                'branch' => 'Branch 2',
                'employee_no' => null,
                'brand' => 'APC',
                'model' => 'Easy UPS BVX1200LI',
                'serial_number' => 'APC-BVX-001',
                'purchase_date' => '2023-06-22',
                'warranty_start' => '2023-06-22',
                'warranty_end' => '2025-06-22',
                'status' => 'Defective',
                'remarks' => 'Battery no longer holds charge.',
            ],
            [
                'asset_code' => 'RS8-CELLPHONE-001',
                'category' => 'Cellphone',
                'branch' => 'Branch 2',
                'employee_no' => 'EMP-004',
                'brand' => 'Samsung',
                'model' => 'Galaxy A25',
                'serial_number' => 'SAM-A25-001',
                'purchase_date' => '2025-06-01',
                'warranty_start' => '2025-06-01',
                'warranty_end' => '2027-06-01',
                'status' => 'Assigned',
                'remarks' => 'Company phone for sales communication.',
            ],
        ];

        foreach ($assets as $data) {
            $categoryId = Category::where('category_name', $data['category'])->value('id');
            $branchId = Branch::where('branch_name', $data['branch'])->value('id');
            $employeeId = $data['employee_no']
                ? Employee::where('employee_no', $data['employee_no'])
                    ->where('employment_status', 'Active')
                    ->value('id')
                : null;

            Asset::updateOrCreate(
                ['asset_code' => $data['asset_code']],
                [
                    'category_id' => $categoryId,
                    'branch_id' => $branchId,
                    'employee_id' => $employeeId,
                    'qr_code' => null,
                    'brand' => $data['brand'],
                    'model' => $data['model'],
                    'serial_number' => $data['serial_number'],
                    'purchase_date' => $data['purchase_date'],
                    'warranty_start' => $data['warranty_start'],
                    'warranty_end' => $data['warranty_end'],
                    'status' => $employeeId ? 'Assigned' : $data['status'],
                    'remarks' => $data['remarks'],
                ]
            );
        }
    }
}
