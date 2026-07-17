<?php

namespace App\Services\AI;

class SemanticResponseFormatter
{
    public function formatFilter(
        string $path,
        string $operator,
        mixed $value,
        string $fallbackLabel
    ): string {
        $filters = config('ai_semantics.filters', []);
        $operators = config('ai_semantics.operators', []);

        $exactKey = $path.'.'.$operator;
        $template = $filters[$exactKey]
            ?? ($operator === 'eq' ? ($filters[$path] ?? null) : null)
            ?? ($operators[$operator] ?? '{label} ay {value}');

        $displayValue = is_array($value)
            ? implode(', ', array_map('strval', $value))
            : (string) $value;

        return strtr($template, [
            '{label}' => $fallbackLabel,
            '{value}' => $displayValue,
        ]);
    }
}
