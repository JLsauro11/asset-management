<?php

namespace App\Services\AI;

use App\Models\Asset;
use App\Models\Category;
use App\Services\AI\Schemas\AiSchemaRegistry;

class EntityExtractorService
{
    public function __construct(
        protected AiSchemaRegistry $schemaRegistry,
        protected TextNormalizerService $normalizer
    ) {}

    public function detect(string $message): ?string
    {
        if (preg_match('/\bRS8-[A-Z0-9\-]+\b/i', $message)) {
            return 'asset';
        }

        $text = $this->normalizer->normalize($message);

        // Asset-only concepts. Warranty, availability, serial, brand and model
        // always describe an asset even when a branch/category is also named.
        if ($this->hasAny($text, [
            'asset', 'assets', 'property tag', 'serial number', 'serial no',
            'warranty', 'available', 'availability', 'unassigned',
            'assigned asset', 'brand', 'model', 'gumagamit',
        ])) {
            return 'asset';
        }

        // An explicit employee noun is the subject. Department/position words
        // in the same sentence are treated as filters, not the main entity.
        if ($this->hasAny($text, ['employee', 'employees', 'staff', 'personnel', 'worker', 'workers'])) {
            return 'employee';
        }

        // A known category value (Laptop, PC, Monitor, etc.) means the user is
        // asking about assets, even when the sentence also contains "branch".
        foreach (Category::query()->pluck('category_name') as $value) {
            if ($this->normalizer->containsPhrase($text, (string) $value)) {
                return 'asset';
            }
        }

        // Known asset field values also make this an asset query.
        foreach (['brand', 'model', 'status', 'serial_number'] as $field) {
            foreach (Asset::query()->whereNotNull($field)->distinct()->pluck($field) as $value) {
                if ($this->normalizer->containsPhrase($text, (string) $value)) {
                    return 'asset';
                }
            }
        }

        // Standalone administrative entities.
        if ($this->hasAny($text, ['department', 'departments', 'dept'])) {
            return 'department';
        }
        if ($this->hasAny($text, ['position', 'positions', 'job title', 'role'])) {
            return 'position';
        }
        if ($this->hasAny($text, ['category', 'categories'])) {
            return 'category';
        }
        if ($this->hasAny($text, ['branch', 'branches', 'office', 'address', 'location'])) {
            return 'branch';
        }

        $scores = [];
        foreach ($this->schemaRegistry->get() as $entity => $schema) {
            $scores[$entity] = 0;
            foreach (($schema['keywords'] ?? []) as $keyword) {
                if ($this->normalizer->containsPhrase($text, $keyword)) {
                    $scores[$entity] += 100 + mb_strlen($keyword);
                }
            }
        }

        arsort($scores);
        $entity = array_key_first($scores);

        return $entity !== null && $scores[$entity] > 0 ? $entity : null;
    }

    protected function hasAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if ($this->normalizer->containsPhrase($text, $phrase)) {
                return true;
            }
        }

        return false;
    }
}
