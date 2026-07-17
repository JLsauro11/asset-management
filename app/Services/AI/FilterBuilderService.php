<?php

namespace App\Services\AI;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Collection;

class FilterBuilderService
{
    public function __construct(
        protected AiSchemaRegistry $schemaRegistry,
        protected TextNormalizerService $normalizer
    ) {}

    public function build(string $message, ?string $entity = null): array
    {
        $filters = [];
        $schemas = $this->schemaRegistry->get();

        if (!$entity || !isset($schemas[$entity])) {
            return $filters;
        }

        $text = $this->normalizer->normalize($message);
        $schema = $schemas[$entity];

        if ($entity === 'asset') {
            // Explicit semantic filters are resolved before database values.
            if ($this->hasAny($text, ['unassigned', 'without employee', 'no employee'])) {
                $filters['_assignment'] = 'unassigned';
            } elseif ($this->hasAny($text, ['assigned assets', 'assigned asset', 'may gumagamit', 'may employee'])) {
                $filters['_assignment'] = 'assigned';
            }

            if ($this->hasAny($text, ['expired warranty', 'warranty expired', 'expired na warranty', 'lampas warranty'])) {
                $filters['_warranty'] = 'expired';
            } elseif ($this->hasAny($text, ['active warranty', 'under warranty', 'may warranty'])) {
                $filters['_warranty'] = 'active';
            } elseif ($this->hasAny($text, ['expiring warranty', 'malapit mag expire', 'mag eexpire'])) {
                $filters['_warranty'] = 'expiring';
            }

            // Status words should work even when the database has title case.
            if ($this->hasAny($text, ['available', 'avail'])) {
                $status = $this->findStatusValue($schema['model'], ['available', 'avail']);
                if ($status !== null) {
                    $filters['status'] = $status;
                }
            } elseif ($this->hasAny($text, ['under maintenance', 'maintenance', 'repair'])) {
                $status = $this->findStatusValue($schema['model'], ['under maintenance', 'maintenance']);
                if ($status !== null) {
                    $filters['status'] = $status;
                }
            } elseif ($this->hasAny($text, ['defective'])) {
                $status = $this->findStatusValue($schema['model'], ['defective']);
                if ($status !== null) {
                    $filters['status'] = $status;
                }
            }
        }

        foreach (($schema['fields'] ?? []) as $field => $config) {
            if (!($config['filterable'] ?? false) || array_key_exists($field, $filters)) {
                continue;
            }

            $value = $this->detectFieldValue($message, $schema['model'], $field);
            if ($value !== null) {
                $filters[$field] = $value;
            }
        }

        foreach (($schema['relationships'] ?? []) as $key => $config) {
            if (!($config['filterable'] ?? false)) {
                continue;
            }

            $relationModel = $this->relationModel($key);
            if (!$relationModel) {
                continue;
            }

            $value = $this->detectFieldValue($message, $relationModel, $config['display_field'], true);
            if ($value !== null) {
                $filters[$key] = $value;
            }
        }

        return $filters;
    }

    protected function detectFieldValue(string $message, string $model, string $field, bool $allowPartial = false): ?string
    {
        $text = $this->normalizer->normalize($message);
        /** @var Collection<int, mixed> $values */
        $values = $model::query()->whereNotNull($field)->distinct()->pluck($field);

        // Exact full-value phrase always wins.
        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $normalized = $this->normalizer->normalize((string) $value);
            if ($normalized !== '' && $this->normalizer->containsPhrase($text, $normalized)) {
                return (string) $value;
            }

            if ($field === 'status') {
                foreach ($this->statusAliases($normalized) as $alias) {
                    if ($this->normalizer->containsPhrase($text, $alias)) {
                        return (string) $value;
                    }
                }
            }
        }

        if (!$allowPartial) {
            return null;
        }

        // Relationship names are often abbreviated in real questions:
        // "IT department" should match "HR & IT - Corporate Services" and
        // "Main Branch" should match "Main Office" when Main is unique.
        $bestValue = null;
        $bestScore = 0;
        $ambiguous = false;
        $queryTokens = $this->meaningfulTokens($text);

        foreach ($values as $value) {
            $valueText = $this->normalizer->normalize((string) $value);
            $valueTokens = $this->meaningfulTokens($valueText);
            $overlap = array_values(array_intersect($queryTokens, $valueTokens));

            $score = 0;
            foreach ($overlap as $token) {
                $score += strlen($token) >= 4 ? 5 : 3;
            }

            // Prefer values whose distinctive segment is directly mentioned.
            // This also lets "Main Branch" resolve to a unique "Main Office".
            foreach ($this->segments((string) $value) as $segment) {
                if ($segment !== '' && $this->normalizer->containsPhrase($text, $segment)) {
                    $score += 10;
                }
            }

            if ($score === 0) {
                continue;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestValue = (string) $value;
                $ambiguous = false;
            } elseif ($score === $bestScore && $score > 0 && $bestValue !== (string) $value) {
                $ambiguous = true;
            }
        }

        return $bestScore >= 3 && !$ambiguous ? $bestValue : null;
    }

    protected function meaningfulTokens(string $text): array
    {
        $stop = [
            'ang', 'ng', 'mga', 'sa', 'natin', 'ating', 'ilan', 'ano', 'anong',
            'ipakita', 'pakita', 'lahat', 'list', 'show', 'department', 'dept',
            'branch', 'office', 'category', 'position', 'employee', 'employees',
            'asset', 'assets', 'main', // main is handled as a segment below
        ];

        $tokens = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique(array_filter($tokens, static function (string $token) use ($stop): bool {
            return strlen($token) >= 2 && !in_array($token, $stop, true);
        })));
    }

    protected function segments(string $value): array
    {
        $normalized = $this->normalizer->normalize($value);
        $segments = preg_split('/\s*(?:&|\-|\/|,)\s*/u', $normalized) ?: [];
        $segments[] = $normalized;

        // Add first distinctive word so "Main Branch" can resolve Main Office.
        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words) {
            $segments[] = $words[0];
        }

        return array_values(array_unique(array_filter(array_map('trim', $segments))));
    }

    protected function findStatusValue(string $model, array $aliases): ?string
    {
        foreach ($model::query()->whereNotNull('status')->distinct()->pluck('status') as $value) {
            $normalized = $this->normalizer->normalize((string) $value);
            foreach ($aliases as $alias) {
                if ($this->normalizer->containsPhrase($normalized, $alias) || $this->normalizer->containsPhrase($alias, $normalized)) {
                    return (string) $value;
                }
            }
        }

        return null;
    }

    protected function statusAliases(string $status): array
    {
        return match ($status) {
            'available' => ['avail', 'available'],
            'assigned' => ['assigned', 'assign'],
            'under maintenance', 'maintenance' => ['maintenance', 'under maintenance', 'repair'],
            'defective' => ['defective'],
            'disposed' => ['disposed', 'disposal'],
            default => [$status],
        };
    }

    protected function relationModel(string $relation): ?string
    {
        return match ($relation) {
            'branch' => Branch::class,
            'category' => Category::class,
            'employee' => Employee::class,
            'department' => Department::class,
            'position' => Position::class,
            default => null,
        };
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
