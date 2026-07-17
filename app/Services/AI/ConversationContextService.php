<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class ConversationContextService
{
    private const SESSION_KEY = 'rs8_ai_conversation_context_v2';
    private const MAX_HISTORY = 8;
    private const MAX_LIST_ITEMS = 50;

    public function __construct(protected AiSchemaRegistry $schemas) {}

    public function get(): array
    {
        return array_replace_recursive($this->emptyContext(), Session::get(self::SESSION_KEY, []));
    }

    public function reset(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function plannerContext(): array
    {
        $context = $this->get();

        return [
            'last_entity' => $context['last_entity'],
            'last_operation' => $context['last_operation'],
            'last_subject' => $context['last_subject'],
            'last_record' => $context['last_record'],
            'last_list' => array_slice($context['last_list'], 0, 20),
            'last_filters' => $context['last_filters'],
            'last_answer_summary' => $context['last_answer_summary'],
            'recent_turns' => array_slice($context['history'], -5),
        ];
    }

    public function update(string $question, array $plan, array $result, string $reply): void
    {
        $context = $this->get();
        $entity = $plan['root_entity'] ?? $result['entity'] ?? null;
        $rows = collect($result['rows'] ?? []);

        $context['last_entity'] = $entity;
        $context['last_operation'] = $plan['operation'] ?? null;
        $context['last_filters'] = $plan['filters'] ?? [];
        $context['last_answer_summary'] = mb_substr(strip_tags($reply), 0, 500);
        $context['last_record'] = $this->recordContext($entity, $rows->first(), $result);
        $context['last_list'] = $this->listContext($entity, $rows);
        $context['last_subject'] = $this->subjectContext($context['last_record'], $context['last_list']);

        $context['history'][] = [
            'user' => mb_substr($question, 0, 500),
            'assistant' => mb_substr(strip_tags($reply), 0, 700),
            'entity' => $entity,
            'operation' => $plan['operation'] ?? null,
        ];
        $context['history'] = array_slice($context['history'], -self::MAX_HISTORY);

        Session::put(self::SESSION_KEY, $context);
    }

    public function recordClarification(string $question, string $reply): void
    {
        $context = $this->get();
        $context['history'][] = [
            'user' => mb_substr($question, 0, 500),
            'assistant' => mb_substr(strip_tags($reply), 0, 700),
            'entity' => null,
            'operation' => 'clarify',
        ];
        $context['history'] = array_slice($context['history'], -self::MAX_HISTORY);
        Session::put(self::SESSION_KEY, $context);
    }

    private function recordContext(?string $entity, mixed $row, array $result): ?array
    {
        if (is_array($row)) {
            return [
                'entity' => $entity,
                'identifier' => $this->identifierFromRow($entity, $row),
                'data' => array_slice($row, 0, 20, true),
            ];
        }

        $record = collect($result['records'] ?? [])->first();
        if ($record) {
            $identifier = $this->identifierField($entity);
            return [
                'entity' => $entity,
                'identifier' => $identifier ? data_get($record, $identifier) : null,
                'data' => method_exists($record, 'toArray') ? array_slice($record->toArray(), 0, 20, true) : [],
            ];
        }

        return null;
    }

    private function listContext(?string $entity, Collection $rows): array
    {
        return $rows->take(self::MAX_LIST_ITEMS)->values()->map(function ($row, $index) use ($entity) {
            $row = is_array($row) ? $row : (array) $row;
            return [
                'position' => $index + 1,
                'entity' => $entity,
                'identifier' => $this->identifierFromRow($entity, $row),
                'data' => array_slice($row, 0, 12, true),
            ];
        })->all();
    }

    private function subjectContext(?array $record, array $list): ?array
    {
        if ($record && ($record['identifier'] ?? null)) {
            return [
                'entity' => $record['entity'] ?? null,
                'identifier' => $record['identifier'],
            ];
        }

        if (count($list) === 1 && ($list[0]['identifier'] ?? null)) {
            return [
                'entity' => $list[0]['entity'] ?? null,
                'identifier' => $list[0]['identifier'],
            ];
        }

        return null;
    }

    private function identifierFromRow(?string $entity, array $row): mixed
    {
        $identifier = $this->identifierField($entity);
        if ($identifier && array_key_exists($identifier, $row)) {
            return $row[$identifier];
        }

        foreach ($row as $path => $value) {
            if (! is_scalar($value) || $value === '') continue;
            if (preg_match('/(?:_code|_no|_name|fullname)$/', (string) $path)) return $value;
        }

        return null;
    }

    private function identifierField(?string $entity): ?string
    {
        if (! $entity) return null;
        return $this->schemas->get()[$entity]['identifier'] ?? null;
    }

    private function emptyContext(): array
    {
        return [
            'last_entity' => null,
            'last_operation' => null,
            'last_subject' => null,
            'last_record' => null,
            'last_list' => [],
            'last_filters' => [],
            'last_answer_summary' => null,
            'history' => [],
        ];
    }
}
