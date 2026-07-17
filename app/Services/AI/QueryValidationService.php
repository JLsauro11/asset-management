<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Str;

class QueryValidationService
{
    private const OPERATIONS = ['select', 'count', 'group', 'overview', 'system_guide', 'clarify'];
    private const OPERATORS = ['eq', 'neq', 'contains', 'starts_with', 'gt', 'gte', 'lt', 'lte', 'in', 'is_null', 'not_null'];
    private const ANSWER_MODES = ['direct', 'list', 'summary', 'history'];

    public function __construct(
        protected AiSchemaRegistry $schemas,
        protected AiSemanticDictionaryService $dictionary,
    ) {}

    public function validate(array $plan, string $message): array
    {
        if (isset($plan['legacy_plan']) && is_array($plan['legacy_plan'])) {
            $plan = $this->convertLegacyPlan($plan['legacy_plan'], $message) + [
                'planner' => $plan['planner'] ?? 'local_fallback',
                'fallback_reason' => $plan['fallback_reason'] ?? null,
            ];
        }

        $plan = $this->repairCommonIntentMistakes($plan, $message);
        $schemas = $this->schemas->get();
        $operation = in_array($plan['operation'] ?? null, self::OPERATIONS, true)
            ? $plan['operation']
            : 'clarify';
        $entity = isset($schemas[$plan['root_entity'] ?? '']) ? $plan['root_entity'] : null;

        if (in_array($operation, ['select', 'count', 'group'], true) && ! $entity) {
            $operation = 'clarify';
        }

        $select = $this->validPaths($entity, $plan['select'] ?? [], false);
        $filters = $this->validFilters($entity, $plan['filters'] ?? []);
        $sort = $this->validSort($entity, $plan['sort'] ?? []);
        $groupBy = $this->validPaths($entity, $plan['group_by'] ?? [], false);
        $limit = max(1, min((int) ($plan['limit'] ?? 50), 100));
        $answerMode = in_array($plan['answer_mode'] ?? null, self::ANSWER_MODES, true)
            ? $plan['answer_mode']
            : ($operation === 'select' ? 'list' : 'summary');

        return [
            'operation' => $operation,
            'root_entity' => $entity,
            'select' => $select,
            'filters' => $filters,
            'sort' => $sort,
            'group_by' => $groupBy,
            'limit' => $limit,
            'answer_mode' => $answerMode,
            'topic' => is_string($plan['topic'] ?? null) ? trim($plan['topic']) : null,
            'confidence' => is_numeric($plan['confidence'] ?? null) ? (float) $plan['confidence'] : null,
            'clarification' => is_string($plan['clarification'] ?? null) ? trim($plan['clarification']) : null,
            'message' => $message,
            'planner' => $plan['planner'] ?? 'unknown',
            'fallback_reason' => $plan['fallback_reason'] ?? null,
        ];
    }

    private function repairCommonIntentMistakes(array $plan, string $message): array
    {
        $text = Str::of($message)->lower()->squish()->toString();

        if (preg_match('/\b(ilang|bilang|total|how many|count)\b/u', $text)) {
            $plan['operation'] = 'count';
            $plan['answer_mode'] = 'summary';
        }

        if (preg_match('/\b(paano|how to|ibig sabihin|meaning|purpose|gamit ng module)\b/u', $text)) {
            $plan['operation'] = 'system_guide';
        }

        if (($plan['root_entity'] ?? null) === 'asset') {
            $filters = is_array($plan['filters'] ?? null) ? $plan['filters'] : [];

            if (preg_match('/\bassigned\s+(na\s+)?assets?\b|\bassets?\s+na\s+assigned\b/u', $text)) {
                $filters = $this->removeFilterPaths($filters, ['employee']);
                $filters = $this->upsertFilter($filters, 'status', 'eq', 'Assigned');
            }

            if (preg_match('/\bavailable\s+(na\s+)?assets?\b|\bassets?\s+na\s+available\b/u', $text)) {
                $filters = $this->upsertFilter($filters, 'status', 'eq', 'Available');
            }

            if (preg_match('/\bunder\s+maintenance\b|\bmaintenance\s+(na\s+)?assets?\b/u', $text)) {
                $filters = $this->upsertFilter($filters, 'status', 'eq', 'Under Maintenance');
            }

            if (preg_match('/\bwalang\s+(gumagamit|employee|naka[ -]?assign)|\bunassigned\b/u', $text)) {
                $filters = $this->removeFilterPaths($filters, ['status']);
                $filters = $this->upsertFilter($filters, 'employee', 'is_null', null);
            }

            if (preg_match('/\bmay\s+(gumagamit|employee)|\bwith\s+(an\s+)?employee\b/u', $text)) {
                $filters = $this->upsertFilter($filters, 'employee', 'not_null', null);
            }

            $category = $this->detectCategory($text);
            if ($category) {
                $filters = $this->upsertFilter($filters, 'category.category_name', 'eq', $category);
            }

            $plan['filters'] = $filters;
        }

        return $plan;
    }

    private function detectCategory(string $text): ?string
    {
        $map = [
            'laptop' => 'Laptop',
            'cellphone' => 'Cellphone',
            'phone' => 'Cellphone',
            'monitor' => 'Monitor',
            'printer' => 'Printer',
            'router' => 'Router',
            'cctv' => 'CCTV',
            'ups' => 'UPS',
            'pc' => 'PC',
            'computer' => 'PC',
        ];

        foreach ($map as $needle => $value) {
            if (preg_match('/(?<![\pL\pN])'.preg_quote($needle, '/').'(?![\pL\pN])/u', $text)) {
                return $value;
            }
        }

        return null;
    }

    private function upsertFilter(array $filters, string $path, string $operator, mixed $value): array
    {
        $filters = $this->removeFilterPaths($filters, [$path]);
        $filters[] = compact('path', 'operator', 'value');
        return array_values($filters);
    }

    private function removeFilterPaths(array $filters, array $paths): array
    {
        return array_values(array_filter($filters, fn ($filter) => ! in_array($filter['path'] ?? null, $paths, true)));
    }

    private function validFilters(?string $entity, mixed $filters): array
    {
        if (! is_array($filters)) return [];

        $valid = [];
        foreach ($filters as $filter) {
            if (! is_array($filter)) continue;
            $path = is_string($filter['path'] ?? null) ? trim($filter['path']) : '';
            $operator = strtolower((string) ($filter['operator'] ?? 'eq'));
            if (! $path || ! in_array($operator, self::OPERATORS, true)) continue;
            if (! $this->pathExists($entity, $path, true)) continue;

            $value = $filter['value'] ?? null;
            if ($operator === 'in' && ! is_array($value)) continue;
            if (in_array($operator, ['is_null', 'not_null'], true)) $value = null;
            if (is_object($value)) continue;

            if ($entity === 'asset' && $path === 'status' && is_string($value)) {
                $value = $this->canonicalStatus($value);
            }
            if ($entity === 'employee' && $path === 'employment_status' && is_string($value)) {
                $value = $this->canonicalEmploymentStatus($value);
            }

            $valid[] = compact('path', 'operator', 'value');
        }

        return $valid;
    }

    private function canonicalStatus(string $value): string
    {
        foreach (($this->dictionary->definitions()['status_aliases'] ?? []) as $canonical => $aliases) {
            if (strcasecmp($value, $canonical) === 0) return $canonical;
            foreach ($aliases as $alias) {
                if (strcasecmp($value, $alias) === 0) return $canonical;
            }
        }
        return $value;
    }

    private function canonicalEmploymentStatus(string $value): string
    {
        foreach (($this->dictionary->definitions()['employment_status_aliases'] ?? []) as $canonical => $aliases) {
            if (strcasecmp($value, $canonical) === 0) return $canonical;
            foreach ($aliases as $alias) {
                if (strcasecmp($value, $alias) === 0) return $canonical;
            }
        }
        return $value;
    }

    private function validSort(?string $entity, mixed $sort): array
    {
        if (! is_array($sort)) return [];
        $valid = [];
        foreach ($sort as $item) {
            if (! is_array($item)) continue;
            $path = is_string($item['path'] ?? null) ? trim($item['path']) : '';
            $direction = strtolower((string) ($item['direction'] ?? 'asc'));
            if (! $path || str_contains($path, '.') || ! $this->pathExists($entity, $path, true)) continue;
            if (! in_array($direction, ['asc', 'desc'], true)) continue;
            $valid[] = compact('path', 'direction');
        }
        return $valid;
    }

    private function validPaths(?string $entity, mixed $paths, bool $allowRelationTerminal): array
    {
        if (! is_array($paths)) return [];
        return collect($paths)
            ->filter(fn ($path) => is_string($path) && $this->pathExists($entity, trim($path), $allowRelationTerminal))
            ->map(fn ($path) => trim($path))->unique()->values()->all();
    }

    private function pathExists(?string $entity, string $path, bool $allowRelationTerminal): bool
    {
        if (! $entity || $path === '') return false;
        $schemas = $this->schemas->get();
        $segments = explode('.', $path);
        $currentEntity = $entity;

        foreach ($segments as $index => $segment) {
            $schema = $schemas[$currentEntity] ?? null;
            if (! $schema) return false;
            $last = $index === array_key_last($segments);

            if (isset($schema['fields'][$segment])) return $last;
            if (isset($schema['relationships'][$segment])) {
                if ($last) return $allowRelationTerminal;
                $currentEntity = $schema['relationships'][$segment]['related_entity'];
                continue;
            }
            return false;
        }
        return false;
    }

    private function convertLegacyPlan(array $legacy, string $message): array
    {
        $operation = match ($legacy['action'] ?? 'unknown') {
            'count' => 'count', 'overview' => 'overview', 'system_guide' => 'system_guide',
            'breakdown' => 'group', 'list', 'get_property', 'ask' => 'select', default => 'clarify',
        };
        $entity = $legacy['entity'] ?? null;
        $filters = [];
        foreach (($legacy['filters'] ?? []) as $key => $value) {
            if ($key === '_assignment') {
                $filters[] = ['path' => 'employee', 'operator' => $value === 'unassigned' ? 'is_null' : 'not_null', 'value' => null];
                continue;
            }
            if ($key === '_warranty') {
                $today = now()->toDateString();
                $filters[] = match ($value) {
                    'expired' => ['path' => 'warranty_end', 'operator' => 'lt', 'value' => $today],
                    'active' => ['path' => 'warranty_end', 'operator' => 'gte', 'value' => $today],
                    default => ['path' => 'warranty_end', 'operator' => 'not_null', 'value' => null],
                };
                continue;
            }
            $schema = $this->schemas->get()[$entity] ?? [];
            if (isset($schema['relationships'][$key])) {
                $displayField = $schema['relationships'][$key]['display_field'];
                $filters[] = ['path' => $key.'.'.$displayField, 'operator' => 'eq', 'value' => $value];
            } else {
                $filters[] = ['path' => $key, 'operator' => 'eq', 'value' => $value];
            }
        }

        $select = ! empty($legacy['property']) ? [$legacy['property']] : [];
        return [
            'operation' => $operation,
            'root_entity' => $entity,
            'select' => $select,
            'filters' => $filters,
            'sort' => [],
            'group_by' => ! empty($legacy['groupBy']) ? [$legacy['groupBy']] : [],
            'limit' => 50,
            'answer_mode' => $select ? 'direct' : 'list',
            'topic' => $legacy['topic'] ?? null,
            'confidence' => 0.5,
            'clarification' => $legacy['clarification'] ?? null,
            'message' => $message,
        ];
    }
}
