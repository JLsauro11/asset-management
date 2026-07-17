<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DynamicQueryService
{
    public function __construct(protected AiSchemaRegistry $schemaRegistry) {}

    public function execute(array $plan): array
    {
        return match ($plan['operation'] ?? 'clarify') {
            'overview' => $this->overview(),
            'count' => $this->count($plan),
            'select' => $this->select($plan),
            'group' => $this->group($plan),
            default => [
                'handled' => false,
                'clarification' => $plan['clarification'] ?? null,
            ],
        };
    }

    private function count(array $plan): array
    {
        [$query, $schema] = $this->baseQuery($plan);
        if (! $query) return ['handled' => false];

        $this->applyFilters($query, $plan['filters'] ?? [], $plan['root_entity']);

        return [
            'handled' => true,
            'type' => 'generic_count',
            'entity' => $plan['root_entity'],
            'count' => $query->count(),
            'filters' => $plan['filters'] ?? [],
            'plan' => $plan,
        ];
    }

    private function select(array $plan): array
    {
        [$query, $schema] = $this->baseQuery($plan);
        if (! $query) return ['handled' => false];

        $this->applyFilters($query, $plan['filters'] ?? [], $plan['root_entity']);
        $this->applySort($query, $plan['sort'] ?? []);

        $relations = $this->relationPaths($plan['select'] ?? []);
        if ($relations) $query->with($relations);

        $records = $query->limit($plan['limit'] ?? 50)->get();
        $rows = $records->map(fn (Model $record) => $this->projectRecord(
            $record,
            $plan['select'] ?? [],
            $schema['identifier'] ?? 'id'
        ));

        return [
            'handled' => true,
            'type' => 'generic_rows',
            'entity' => $plan['root_entity'],
            'rows' => $rows,
            'records' => $records,
            'select' => $plan['select'] ?? [],
            'filters' => $plan['filters'] ?? [],
            'answer_mode' => $plan['answer_mode'] ?? 'list',
            'plan' => $plan,
        ];
    }

    private function group(array $plan): array
    {
        $groupPaths = $plan['group_by'] ?? [];
        if (count($groupPaths) !== 1 || str_contains($groupPaths[0], '.')) {
            return ['handled' => false, 'clarification' => 'Isang direct field muna ang puwedeng gamitin sa breakdown.'];
        }

        [$query] = $this->baseQuery($plan);
        if (! $query) return ['handled' => false];

        $this->applyFilters($query, $plan['filters'] ?? [], $plan['root_entity']);
        $field = $groupPaths[0];
        $rows = $query->select($field.' as label', DB::raw('COUNT(*) as count'))
            ->groupBy($field)
            ->orderByDesc('count')
            ->get();

        return [
            'handled' => true,
            'type' => 'generic_group',
            'entity' => $plan['root_entity'],
            'group_by' => $field,
            'rows' => $rows,
            'plan' => $plan,
        ];
    }

    private function overview(): array
    {
        $counts = [];
        foreach ($this->schemaRegistry->get() as $entity => $schema) {
            $counts[$entity] = $schema['model']::count();
        }

        return ['handled' => true, 'type' => 'overview', 'counts' => $counts];
    }

    private function baseQuery(array $plan): array
    {
        $schemas = $this->schemaRegistry->get();
        $schema = $schemas[$plan['root_entity'] ?? ''] ?? null;

        return $schema
            ? [$schema['model']::query(), $schema]
            : [null, null];
    }

    private function applyFilters(Builder $query, array $filters, string $rootEntity): void
    {
        foreach ($filters as $filter) {
            $path = $filter['path'];
            $operator = $filter['operator'];
            $value = $filter['value'] ?? null;
            $segments = explode('.', $path);
            $field = array_pop($segments);

            if (! $segments) {
                if ($this->isRelationship($rootEntity, $field)) {
                    $operator === 'is_null'
                        ? $query->whereDoesntHave($field)
                        : $query->whereHas($field);
                    continue;
                }

                $this->applyColumnCondition($query, $field, $operator, $value);
                continue;
            }

            $relationPath = implode('.', $segments);
            $query->whereHas($relationPath, function (Builder $related) use ($field, $operator, $value) {
                $this->applyColumnCondition($related, $field, $operator, $value);
            });
        }
    }

    private function applyColumnCondition(Builder $query, string $field, string $operator, mixed $value): void
    {
        match ($operator) {
            'eq' => is_string($value)
                ? $query->whereRaw('LOWER('.$query->getModel()->qualifyColumn($field).') = ?', [mb_strtolower($value)])
                : $query->where($field, $value),
            'neq' => is_string($value)
                ? $query->whereRaw('LOWER('.$query->getModel()->qualifyColumn($field).') <> ?', [mb_strtolower($value)])
                : $query->where($field, '<>', $value),
            'contains' => $query->where($field, 'like', '%'.$value.'%'),
            'starts_with' => $query->where($field, 'like', $value.'%'),
            'gt' => $query->where($field, '>', $value),
            'gte' => $query->where($field, '>=', $value),
            'lt' => $query->where($field, '<', $value),
            'lte' => $query->where($field, '<=', $value),
            'in' => $query->whereIn($field, (array) $value),
            'is_null' => $query->whereNull($field),
            'not_null' => $query->whereNotNull($field),
            default => null,
        };
    }

    private function applySort(Builder $query, array $sort): void
    {
        foreach ($sort as $item) {
            $query->orderBy($item['path'], $item['direction']);
        }
    }

    private function relationPaths(array $select): array
    {
        $relations = [];

        foreach ($select as $path) {
            if (! str_contains($path, '.')) continue;
            $segments = explode('.', $path);
            array_pop($segments);
            if ($segments) $relations[] = implode('.', $segments);
        }

        return array_values(array_unique($relations));
    }

    private function projectRecord(Model $record, array $paths, string $identifier): array
    {
        if (! $paths) {
            $paths = [$identifier];
        }

        $row = [];
        foreach ($paths as $path) {
            $row[$path] = $this->extractPath($record, explode('.', $path));
        }

        if (! array_key_exists($identifier, $row)) {
            $row[$identifier] = $record->{$identifier} ?? null;
        }

        return $row;
    }

    private function extractPath(mixed $value, array $segments): mixed
    {
        if ($value === null) return null;
        if (! $segments) return $this->normalizeValue($value);

        $segment = array_shift($segments);

        if ($value instanceof Collection) {
            return $value->map(fn ($item) => $this->extractPath($item, array_merge([$segment], $segments)))
                ->filter(fn ($item) => $item !== null && $item !== '')
                ->values()
                ->all();
        }

        $next = data_get($value, $segment);
        return $this->extractPath($next, $segments);
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone', 'Asia/Manila'))->format('Y-m-d H:i:s');
        }
        if ($value instanceof Collection) return $value->values()->all();
        if ($value instanceof Model) return $value->toArray();
        return $value;
    }

    private function isRelationship(string $entity, string $name): bool
    {
        return isset($this->schemaRegistry->get()[$entity]['relationships'][$name]);
    }
}
