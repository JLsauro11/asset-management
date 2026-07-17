<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;

class FilterResolverService
{
    public function __construct(
        protected AiSchemaRegistry $schemaRegistry
    ) {}

public function resolve(?string $entity, array $candidates, array $filters): array
{
    $schemas = $this->schemaRegistry->get();

    if (!$entity || !isset($schemas[$entity])) {
        return $filters;
    }

    $schema = $schemas[$entity];

    foreach ($candidates as $field => $value) {
        // Keep a database-resolved filter when one already exists. For example,
        // FilterBuilder may resolve "Main Branch" to the actual record
        // "Main Office". A raw candidate must not overwrite that match.
        if (isset($schema['fields'][$field]) && !array_key_exists($field, $filters)) {
            $filters[$field] = $value;
        }
    }

    return $filters;
}
}