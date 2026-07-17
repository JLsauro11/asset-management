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

class AiAssistantCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $department = Department::create(['department_name' => 'HR & IT - Corporate Services']);
        $position = Position::create(['position_name' => 'IT Specialist']);
        $employee1 = Employee::create(['employee_no' => 'EMP-001', 'fullname' => 'Jhon Lewis A. Sauro', 'department_id' => $department->id, 'position_id' => $position->id]);
        Employee::create(['employee_no' => 'EMP-002', 'fullname' => 'Sample Employee']);
        $branch = Branch::create(['branch_name' => 'Main Office']);
        $category = Category::create(['category_name' => 'Laptop']);

        Asset::create([
            'category_id' => $category->id,
            'branch_id' => $branch->id,
            'employee_id' => $employee1->id,
            'asset_code' => 'RS8-LAPTOP-001',
            'brand' => 'ASUS',
            'model' => 'A1',
            'serial_number' => 'SN001',
            'status' => 'Assigned',
        ]);
        Asset::create([
            'category_id' => $category->id,
            'branch_id' => $branch->id,
            'employee_id' => null,
            'asset_code' => 'RS8-LAPTOP-002',
            'brand' => 'GIGABYTE',
            'model' => 'G2',
            'serial_number' => 'SN002',
            'status' => 'Available',
        ]);

        app(AiMetadataService::class)->clear();
    }

    /** @dataProvider questionProvider */
    public function test_core_questions(string $question, array $mustContain): void
    {
        $reply = app(AiRouter::class)->handle($question)['reply'];

        foreach ($mustContain as $expected) {
            $this->assertStringContainsString($expected, $reply, "Reply was: {$reply}");
        }
    }

    public static function questionProvider(): array
    {
        return [
            ['Ilang assets?', ['2 assets']],
            ['Ipakita lahat ng employees.', ['Jhon Lewis A. Sauro', 'Sample Employee']],
            ['Ilang employee sa IT department?', ['1 employee', 'HR & IT - Corporate Services']],
            ['Ilang laptop sa Main Branch?', ['2 assets', 'Laptop', 'Main Office']],
            ['Paano mag-add ng asset?', ['Para mag-add ng asset', 'Add Asset']],
            ['Ano ang ibig sabihin ng Under Maintenance?', ['Under Maintenance', 'inaayos']],
            ['Aling assets ang walang gumagamit?', ['RS8-LAPTOP-002']],
        ];
    }
}
