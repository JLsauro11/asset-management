<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            [
                'employee_no' => 'EMP-001',
                'fullname' => 'Juan Dela Cruz',
                'department' => 'HR & IT - Corporate Services',
                'position' => 'IT SPECIALIST',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-002',
                'fullname' => 'Maria Santos',
                'department' => 'HR & IT - Corporate Services',
                'position' => 'HR GENERALIST',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-003',
                'fullname' => 'Carlo Reyes',
                'department' => 'Finance - Corporate Services',
                'position' => 'ACCOUNTING ASSOCIATE',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-004',
                'fullname' => 'Anne Cruz',
                'department' => 'Wholesale - Business Unit',
                'position' => 'SALES EXECUTIVE',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-005',
                'fullname' => 'Kevin Lim',
                'department' => 'Team Redspeed Shop - Corporate Services',
                'position' => 'WAREHOUSE HELPER',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-006',
                'fullname' => 'Mark Ramos',
                'department' => 'Purchasing - Corporate Services',
                'position' => 'PURCHASING OFFICER',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-007',
                'fullname' => 'Ella Garcia',
                'department' => 'E-Commerce - Business Unit',
                'position' => 'SOCIAL MEDIA SPECIALIST',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-008',
                'fullname' => 'Patrick Tan',
                'department' => 'Research and Product Development - Corporate Services',
                'position' => 'INDUSTRIAL DESIGNER',
                'employment_status' => 'Active',
                'resignation_date' => null,
            ],
            [
                'employee_no' => 'EMP-009',
                'fullname' => 'Jhon Lewis A. Sauro',
                'department' => 'HR & IT - Corporate Services',
                'position' => 'IT SPECIALIST',
                'employment_status' => 'Resigned',
                'resignation_date' => '2026-07-11',
            ],
            [
                'employee_no' => 'EMP-010',
                'fullname' => 'Sample Employee',
                'department' => 'Purchasing - Corporate Services',
                'position' => 'PURCHASING LOGISTICS',
                'employment_status' => 'Resigned',
                'resignation_date' => '2026-07-10',
            ],
        ];

        foreach ($employees as $data) {
            $departmentId = Department::where('department_name', $data['department'])->value('id');
            $positionId = Position::where('position_name', $data['position'])->value('id');

            Employee::updateOrCreate(
                ['employee_no' => $data['employee_no']],
                [
                    'fullname' => $data['fullname'],
                    'department_id' => $departmentId,
                    'position_id' => $positionId,
                    'employment_status' => $data['employment_status'],
                    'resignation_date' => $data['resignation_date'],
                ]
            );
        }
    }
}
