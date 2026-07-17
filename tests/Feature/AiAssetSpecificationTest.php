<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetSpecification;
use App\Models\Branch;
use App\Models\Category;
use App\Models\SpecificationType;
use App\Services\AI\AiRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAssetSpecificationTest extends TestCase
{
    use RefreshDatabase;

    private Asset $asset;
    private SpecificationType $processor;
    private SpecificationType $ram;
    private SpecificationType $gpu;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.planner_enabled' => false]);

        $category = Category::create(['category_name' => 'PC']);
        $branch = Branch::create(['branch_name' => 'Main Branch']);

        $this->processor = SpecificationType::create([
            'category_id' => $category->id,
            'name' => 'Processor',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $this->ram = SpecificationType::create([
            'category_id' => $category->id,
            'name' => 'RAM',
            'is_required' => true,
            'sort_order' => 2,
        ]);
        $this->gpu = SpecificationType::create([
            'category_id' => $category->id,
            'name' => 'GPU',
            'is_required' => false,
            'sort_order' => 3,
        ]);

        $this->asset = Asset::create([
            'category_id' => $category->id,
            'branch_id' => $branch->id,
            'asset_code' => 'RS8-PC-001',
            'brand' => 'Custom Build',
            'model' => 'Office PC',
            'serial_number' => 'PC001',
            'status' => 'Available',
        ]);

        AssetSpecification::create([
            'asset_id' => $this->asset->id,
            'specification_type_id' => $this->processor->id,
            'value' => 'Intel Core i5-12400',
        ]);
        AssetSpecification::create([
            'asset_id' => $this->asset->id,
            'specification_type_id' => $this->ram->id,
            'value' => '16GB DDR4 Kingston',
        ]);
    }

    public function test_it_answers_all_specs_of_an_asset(): void
    {
        $result = app(AiRouter::class)->handle('Ano ang specs ng rs8-pc-001?');

        $this->assertSame('database', $result['source']);
        $this->assertSame('asset_specification_query', $result['planner']);
        $this->assertStringContainsString('RS8-PC-001', $result['reply']);
        $this->assertStringContainsString('Processor: Intel Core i5-12400', $result['reply']);
        $this->assertStringContainsString('RAM: 16GB DDR4 Kingston', $result['reply']);
    }

    public function test_it_answers_one_requested_specification(): void
    {
        $result = app(AiRouter::class)->handle('Ano ang processor ng RS8-PC-001?');

        $this->assertSame(
            'Ang Processor ng RS8-PC-001 ay Intel Core i5-12400.',
            $result['reply']
        );
    }

    public function test_it_reports_an_optional_specification_with_no_value(): void
    {
        $result = app(AiRouter::class)->handle('May GPU ba ang RS8-PC-001?');

        $this->assertSame(
            'Walang nakalagay na GPU para sa RS8-PC-001.',
            $result['reply']
        );
    }

    public function test_it_does_not_hijack_non_specification_asset_questions(): void
    {
        $result = app(AiRouter::class)->handle('Ano ang status ng RS8-PC-001?');

        $this->assertNotSame('asset_specification_query', $result['planner']);
    }
}
