<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\AI\AiMetadataService;
use App\Services\AI\AiRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAssistantRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $it = Department::create(['department_name' => 'HR & IT - Corporate Services']);
        $purchasing = Department::create(['department_name' => 'Purchasing']);
        $itSpecialist = Position::create(['position_name' => 'IT SPECIALIST']);
        $hrGeneralist = Position::create(['position_name' => 'HR GENERALIST']);

        $jhon = Employee::create([
            'employee_no' => 'EMP-003',
            'fullname' => 'Jhon Lewis A. Sauro',
            'department_id' => $it->id,
            'position_id' => $itSpecialist->id,
        ]);
        $sample = Employee::create([
            'employee_no' => 'EMP-001',
            'fullname' => 'Sample Employee',
            'department_id' => null,
            'position_id' => null,
        ]);

        $main = Branch::create(['branch_name' => 'Main Office']);
        $laptop = Category::create(['category_name' => 'Laptop']);

        Asset::create([
            'category_id' => $laptop->id,
            'branch_id' => $main->id,
            'employee_id' => $jhon->id,
            'asset_code' => 'RS8-LAPTOP-001',
            'brand' => 'ASUS',
            'model' => 'ASUS',
            'serial_number' => '121212ABC1',
            'status' => 'Assigned',
        ]);
        Asset::create([
            'category_id' => $laptop->id,
            'branch_id' => $main->id,
            'employee_id' => null,
            'asset_code' => 'RS8-LAPTOP-002',
            'brand' => 'GIGABYTE',
            'model' => 'GIGABYTE123',
            'serial_number' => '121212ABC',
            'status' => 'Available',
        ]);

        app(AiMetadataService::class)->clear();
    }

    public function test_ilang_assets_is_count_not_list(): void
    {
        $reply = app(AiRouter::class)->handle('Ilang assets?')['reply'];
        $this->assertStringContainsString('2 assets', $reply);
        $this->assertStringNotContainsString('Narito ang mga assets', $reply);
    }

    public function test_list_all_employees_does_not_treat_sample_employee_as_filter(): void
    {
        $reply = app(AiRouter::class)->handle('Ipakita lahat ng employees.')['reply'];
        $this->assertStringContainsString('Jhon Lewis A. Sauro', $reply);
        $this->assertStringContainsString('Sample Employee', $reply);
        $this->assertStringNotContainsString('name ay Sample Employee', $reply);
    }

    public function test_it_department_matches_the_correct_department_only(): void
    {
        $reply = app(AiRouter::class)->handle('Ilang employee sa IT department?')['reply'];
        $this->assertStringContainsString('1 employee', $reply);
        $this->assertStringContainsString('HR & IT - Corporate Services', $reply);
        $this->assertStringNotContainsString('Purchasing', $reply);
        $this->assertStringNotContainsString('HR GENERALIST', $reply);
    }

    public function test_laptop_main_branch_is_count_with_both_filters(): void
    {
        $reply = app(AiRouter::class)->handle('Ilang laptop sa Main Branch?')['reply'];
        $this->assertStringContainsString('2 assets', $reply);
        $this->assertStringContainsString('Laptop', $reply);
        $this->assertStringContainsString('Main Office', $reply);
    }

    public function test_unassigned_does_not_accidentally_add_assigned_status_filter(): void
    {
        $reply = app(AiRouter::class)->handle('Aling assets ang walang gumagamit?')['reply'];
        $this->assertStringContainsString('RS8-LAPTOP-002', $reply);
        $this->assertStringNotContainsString('status ay Assigned', $reply);
    }
}
