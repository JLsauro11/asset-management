<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'category_name' => 'PC',
                'icon' => 'bi bi-pc-display',
            ],
            [
                'category_name' => 'Cellphone',
                'icon' => 'bi bi-phone',
            ],
            [
                'category_name' => 'Monitor',
                'icon' => 'bi bi-display',
            ],
            [
                'category_name' => 'Printer',
                'icon' => 'bi bi-printer',
            ],
            [
                'category_name' => 'Laptop',
                'icon' => 'bi bi-laptop',
            ],
            [
                'category_name' => 'CCTV',
                'icon' => 'bi bi-camera-video',
            ],
            [
                'category_name' => 'Router',
                'icon' => 'bi bi-router',
            ],
            [
                'category_name' => 'UPS',
                'icon' => 'bi bi-battery-charging',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                [
                    'category_name' => $category['category_name'],
                ],
                [
                    'icon' => $category['icon'],
                ]
            );
        }
    }
}