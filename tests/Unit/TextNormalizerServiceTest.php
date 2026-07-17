<?php

namespace Tests\Unit;

use App\Services\AI\TextNormalizerService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextNormalizerServiceTest extends TestCase
{
    #[DataProvider('employeeQuestions')]
    public function test_employee_terms_are_not_corrupted(string $question, string $expected): void
    {
        $normalizer = new TextNormalizerService();

        $this->assertSame($expected, $normalizer->normalize($question));
    }

    public static function employeeQuestions(): array
    {
        return [
            ['ilan ang employee?', 'ilan ang employee'],
            ['Ilan ang employees natin?', 'ilan ang employees natin'],
            ['ilan ang empleyado?', 'ilan ang employee'],
            ['ilan ang employe?', 'ilan ang employee'],
            ['ilan ang emplyee?', 'ilan ang employee'],
        ];
    }
}
