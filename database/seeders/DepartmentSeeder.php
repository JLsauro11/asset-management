<?php
namespace Database\Seeders;
use App\Models\Department;
use Illuminate\Database\Seeder;
class DepartmentSeeder extends Seeder { public function run(): void { foreach ([
            'Boss J - Corporate Services',
            'Dynamix Performance Blue Corp.',
            'E-Commerce - Business Unit',
            'Finance - Corporate Services',
            'HR & IT - Corporate Services',
            'Motoworkz OPC - Business Unit',
            'Nanomoly - Business Unit',
            'Purchasing - Corporate Services',
            'RS8 Taiwan Parts - Business Unit',
            'Research and Product Development - Corporate Services',
            'SRF Worldwide Racing - Business Unit',
            'Team Redspeed Shop - Corporate Services',
            'Wholesale - Business Unit',
        ] as $name) Department::firstOrCreate(['department_name' => $name]); } }
