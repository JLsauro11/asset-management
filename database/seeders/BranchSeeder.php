<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Branch;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            'Main Office',
            'Branch 1',
            'Branch 2',
        ];

        foreach ($branches as $branch) {
            Branch::firstOrCreate([
                'branch_name' => $branch
            ]);
        }
    }
}