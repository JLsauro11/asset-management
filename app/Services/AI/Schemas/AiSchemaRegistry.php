<?php

namespace App\Services\AI\Schemas;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

class AiSchemaRegistry
{
    private const CACHE_KEY = 'rs8_ai_dynamic_schema_v3';

    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, fn () => $this->discover());
    }

    public function clear(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function entityForModel(string $modelClass): ?string
    {
        foreach ($this->get() as $entity => $schema) {
            if (($schema['model'] ?? null) === $modelClass) {
                return $entity;
            }
        }

        return null;
    }

    public function publicSchema(): array
    {
        $output = [];

        foreach ($this->get() as $entity => $schema) {
            $output[$entity] = [
                'label' => $schema['label'],
                'plural' => $schema['plural'],
                'identifier' => $schema['identifier'],
                'fields' => array_keys($schema['fields'] ?? []),
                'relationships' => collect($schema['relationships'] ?? [])
                    ->map(fn (array $relation) => [
                        'entity' => $relation['related_entity'],
                        'type' => $relation['type'],
                        'display_field' => $relation['display_field'],
                    ])->all(),
            ];
        }

        return $output;
    }

    private function discover(): array
    {
        $models = [];

        foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
            $class = 'App\\Models\\'.pathinfo($file, PATHINFO_FILENAME);
            if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
                continue;
            }

            $model = app($class);
            if (! Schema::hasTable($model->getTable())) {
                continue;
            }

            $models[$class] = [
                'instance' => $model,
                'entity' => Str::singular($model->getTable()),
                'columns' => Schema::getColumnListing($model->getTable()),
            ];
        }

        $schemas = [];

        foreach ($models as $class => $info) {
            /** @var Model $model */
            $model = $info['instance'];
            $entity = $info['entity'];
            $hidden = array_unique(array_merge($model->getHidden(), ['password', 'remember_token']));
            $columns = array_values(array_filter($info['columns'], fn ($column) => ! in_array($column, $hidden, true)));

            $schemas[$entity] = [
                'model' => $class,
                'table' => $model->getTable(),
                'label' => Str::of($entity)->replace('_', ' ')->lower()->toString(),
                'plural' => Str::of($model->getTable())->replace('_', ' ')->lower()->toString(),
                'identifier' => $this->identifier($columns, $entity),
                'keywords' => $this->terms([$entity, $model->getTable(), class_basename($class)]),
                'fields' => $this->fields($columns),
                'relationships' => $this->relations($model, $models),
                'timestamps' => $model->usesTimestamps(),
            ];
        }

        ksort($schemas);

        return $schemas;
    }

    private function fields(array $columns): array
    {
        $fields = [];

        foreach ($columns as $column) {
            if ($column === 'id' || Str::endsWith($column, '_id')) {
                continue;
            }

            $label = Str::of($column)->replace('_', ' ')->lower()->toString();
            $fields[$column] = [
                'label' => $label,
                'keywords' => $this->terms([$column, $label]),
                'filterable' => ! in_array($column, ['created_at', 'updated_at'], true),
                'searchable' => ! in_array($column, ['created_at', 'updated_at'], true),
            ];
        }

        return $fields;
    }

    private function relations(Model $model, array $models): array
    {
        $result = [];
        $reflection = new ReflectionClass($model);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }
            if ($method->getNumberOfRequiredParameters() > 0 || $method->isStatic()) {
                continue;
            }

            try {
                $relation = $method->invoke($model);
                if (! $relation instanceof Relation) {
                    continue;
                }

                $related = $relation->getRelated();

                // Some framework traits expose relationships whose backing table is
                // optional (for example User::notifications() from Notifiable).
                // Never register those relationships unless the table really exists.
                if (! Schema::hasTable($related->getTable())) {
                    continue;
                }

                $relatedClass = get_class($related);
                $relatedColumns = $models[$relatedClass]['columns']
                    ?? Schema::getColumnListing($related->getTable());
                $relatedEntity = $models[$relatedClass]['entity'] ?? Str::singular($related->getTable());
                $name = $method->getName();

                $result[$name] = [
                    'label' => Str::of($name)->replace('_', ' ')->lower()->toString(),
                    'relation' => $name,
                    'display_field' => $this->identifier($relatedColumns, $relatedEntity),
                    'related_model' => $relatedClass,
                    'related_entity' => $relatedEntity,
                    'related_table' => $related->getTable(),
                    'filterable' => true,
                    'keywords' => $this->terms([$name, Str::singular($name), $related->getTable(), class_basename($related)]),
                    'type' => class_basename($relation),
                ];
            } catch (Throwable) {
                // Non-relationship methods are ignored safely.
            }
        }

        return $result;
    }

    private function identifier(array $columns, string $entity): string
    {
        $preferred = [
            $entity.'_code', $entity.'_no', $entity.'_number', $entity.'_name',
            'name', 'fullname', 'title', 'code', 'email', 'serial_number', 'id',
        ];

        foreach ($preferred as $field) {
            if (in_array($field, $columns, true)) {
                return $field;
            }
        }

        foreach ($columns as $field) {
            if (! Str::endsWith($field, '_id') && ! in_array($field, ['created_at', 'updated_at'], true)) {
                return $field;
            }
        }

        return 'id';
    }

    private function terms(array $values): array
    {
        return collect($values)->flatMap(function ($value) {
            $value = Str::of((string) $value)->replace('_', ' ')->lower()->trim()->toString();
            return [$value, Str::singular($value), Str::plural($value)];
        })->filter()->unique()->values()->all();
    }
}
