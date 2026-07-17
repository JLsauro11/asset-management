<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\SpecificationType;
use Illuminate\Database\Seeder;

class SpecificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $pc = Category::whereRaw('LOWER(category_name) = ?', ['pc'])->first();

        if (! $pc) {
            return;
        }

        $specifications = [
            ['name' => 'Monitor', 'placeholder' => 'e.g. LG 24MP400 / 24 inch', 'is_required' => false],
            ['name' => 'Processor', 'placeholder' => 'e.g. Intel Core i5-12400', 'is_required' => true],
            ['name' => 'Motherboard', 'placeholder' => 'e.g. ASUS PRIME B660M-K', 'is_required' => false],
            ['name' => 'RAM', 'placeholder' => 'e.g. 16GB DDR4 Kingston', 'is_required' => true],
            ['name' => 'GPU', 'placeholder' => 'Optional / e.g. NVIDIA RTX 3060', 'is_required' => false],
            ['name' => 'HDD', 'placeholder' => 'Optional / e.g. 1TB Seagate', 'is_required' => false],
            ['name' => 'SSD', 'placeholder' => 'e.g. 512GB NVMe Samsung', 'is_required' => false],
            ['name' => 'Power Supply', 'placeholder' => 'e.g. Corsair 650W', 'is_required' => false],
            ['name' => 'Operating System', 'placeholder' => 'e.g. Windows 11 Pro', 'is_required' => false],
            ['name' => 'Keyboard', 'placeholder' => 'Optional / brand and model', 'is_required' => false],
            ['name' => 'Mouse', 'placeholder' => 'Optional / brand and model', 'is_required' => false],
        ];

        foreach ($specifications as $index => $specification) {
            SpecificationType::updateOrCreate(
                [
                    'category_id' => $pc->id,
                    'name' => $specification['name'],
                ],
                [
                    'input_type' => 'text',
                    'placeholder' => $specification['placeholder'],
                    'is_required' => $specification['is_required'],
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
