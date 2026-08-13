<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AiMetadataService
{
    public function __construct(protected AiSchemaRegistry $schemas) {}

    public function get(): array
    {
        return Cache::remember('rs8_ai_dynamic_metadata_v2', 120, function () {
            $metadata = ['entities' => []];
            foreach ($this->schemas->get() as $entity => $schema) {
                $model = $schema['model'];
                $entry = [
                    'table' => $schema['table'],
                    'identifier' => $schema['identifier'],
                    'fields' => array_keys($schema['fields']),
                    'relationships' => [],
                    'sample_values' => [],
                ];

                foreach ($schema['fields'] as $field => $config) {
                    if (! ($config['filterable'] ?? false)) continue;

                    try {
                        $entry['sample_values'][$field] = $model::query()->whereNotNull($field)
                            ->distinct()->limit(100)->pluck($field)->filter(fn ($v) => $v !== '')->values()->all();
                    } catch (\Throwable $e) {
                        Log::debug('AI metadata field skipped', [
                            'entity' => $entity,
                            'field' => $field,
                            'message' => $e->getMessage(),
                        ]);
                        $entry['sample_values'][$field] = [];
                    }
                }

                foreach ($schema['relationships'] as $name => $relation) {
                    $related = $relation['related_model'];
                    $display = $relation['display_field'];
                    $relatedTable = $relation['related_table'] ?? (new $related)->getTable();

                    if (! Schema::hasTable($relatedTable) || ! Schema::hasColumn($relatedTable, $display)) {
                        continue;
                    }

                    try {
                        $entry['relationships'][$name] = [
                            'display_field' => $display,
                            'values' => $related::query()->whereNotNull($display)
                                ->distinct()->limit(150)->pluck($display)->filter()->values()->all(),
                        ];
                    } catch (\Throwable $e) {
                        Log::debug('AI metadata relationship skipped', [
                            'entity' => $entity,
                            'relationship' => $name,
                            'message' => $e->getMessage(),
                        ]);
                    }
                }
                $metadata['entities'][$entity] = $entry;
            }
            return $metadata;
        });
    }

    public function clear(): void
    {
        Cache::forget('rs8_ai_dynamic_metadata_v2');
        $this->schemas->clear();
    }
}
