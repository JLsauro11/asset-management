<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiQueryPlanner
{
    public function __construct(
        protected AiSchemaRegistry $schemas,
        protected AiMetadataService $metadata,
        protected AiSemanticDictionaryService $dictionary,
        protected UniversalQueryPlanner $fallbackPlanner,
        protected ConversationContextService $context,
    ) {}

    public function plan(string $message): array
    {
        $apiKey = config('services.gemini.api_key');

        if (! config('services.gemini.planner_enabled', true) || ! $apiKey) {
            return $this->localPlan($message, $apiKey ? 'planner_disabled' : 'missing_api_key');
        }

        try {
            $model = config('services.gemini.model', 'gemini-2.5-flash');
            $response = Http::timeout(35)->retry(1, 400)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => ['parts' => [['text' => $this->systemPrompt()]]],
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [[
                            'text' => json_encode([
                                'question' => $message,
                                'live_metadata' => $this->safeMetadata(),
                                'conversation_context' => $this->context->plannerContext(),
                            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                        ]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'maxOutputTokens' => 1800,
                        'responseMimeType' => 'application/json',
                    ],
                ]
            );

            if (! $response->successful()) {
                Log::warning('Gemini planner HTTP failure', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 1000)]);
                return $this->localPlan($message, 'gemini_http_error');
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            $plan = $this->decodeJson(is_string($text) ? $text : null);

            if (! is_array($plan)) {
                return $this->localPlan($message, 'invalid_gemini_json');
            }

            $plan['message'] = $message;
            $plan['planner'] = 'gemini_semantic_v3';

            return $plan;
        } catch (\Throwable $e) {
            Log::warning('Gemini planner exception', ['message' => $e->getMessage(), 'exception' => get_class($e)]);
            return $this->localPlan($message, 'gemini_exception');
        }
    }

    public function localPlan(string $message, string $reason = 'manual_fallback'): array
    {
        $legacy = $this->fallbackPlanner->plan($message);

        return [
            'legacy_plan' => $legacy,
            'message' => $message,
            'planner' => 'local_fallback',
            'fallback_reason' => $reason,
        ];
    }

    protected function systemPrompt(): string
    {
        $schema = json_encode($this->schemas->publicSchema(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $dictionary = json_encode($this->dictionary->definitions(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
You are the intent and database query planner for the RS8 Asset Management System.
You never answer the user directly. Return exactly one JSON object only.

OUTPUT SHAPE:
{
  "operation": "select|count|group|overview|system_guide|clarify",
  "root_entity": "asset|employee|branch|category|department|position|asset_assignment|null",
  "select": ["field.or.relationship.path"],
  "filters": [{"path":"field.or.relationship.path","operator":"eq|neq|contains|starts_with|gt|gte|lt|lte|in|is_null|not_null","value":null}],
  "sort": [{"path":"root_field","direction":"asc|desc"}],
  "group_by": ["root_field"],
  "limit": 50,
  "answer_mode": "direct|list|summary|history",
  "topic": null,
  "confidence": 0.0,
  "clarification": null
}

STRICT RULES:
1. Use only entities, fields, and relationships listed in AVAILABLE SCHEMA.
2. Use LIVE DATABASE VALUES to resolve names such as Main Branch/Main Office, IT department, categories, employee names, statuses, and codes.
3. Never invent a database value.
4. "assigned asset/assets" means status = Assigned. It does NOT automatically mean employee is not null.
5. "may employee/may gumagamit" means employee not_null.
6. "walang gumagamit/unassigned" means employee is_null.
7. Current assignee uses asset.employee. Previous assignee/history uses asset_assignment.
8. Use count for ilang/how many/bilang/total.
9. Use system_guide for how-to, meaning, purpose, workflow, or module instructions.
10. Ask clarification only when the subject truly cannot be determined.
11. Default to dates without time unless the user explicitly asks for oras/time/exact.
12. For status words, use exact canonical database values from the semantic dictionary or live metadata.
13. For category words such as laptop, PC, monitor, printer, CCTV, router, UPS, or cellphone, filter category.category_name.
14. Preserve identifiers such as RS8-LAPTOP-001 and EMP-001 exactly.
15. Use CONVERSATION CONTEXT to resolve pronouns and follow-ups: siya/niya/he/she/it/ito/iyan/iyon, 'ipakita mo', 'yung mga iyon', 'may iba pa ba', and omitted subjects.
16. For ordinal references such as una/pangalawa/pangatlo/first/second/third, use the matching item from conversation_context.last_list and copy its identifier into a filter.
17. A follow-up must inherit only relevant prior filters. Do not blindly carry old filters when the user changes subject.
18. When the prior answer identifies an employee and the user asks 'anong department niya?', query that employee's department. When the user asks 'may iba pa ba siyang assets?', query assets related to that employee.
19. If context contains several possible referents and the user does not identify one, return operation clarify with a concise clarification question.

SEMANTIC DICTIONARY:
{$dictionary}

AVAILABLE SCHEMA:
{$schema}
PROMPT;
    }

    protected function safeMetadata(): array
    {
        try {
            return $this->metadata->get();
        } catch (\Throwable $e) {
            Log::warning('AI metadata failure', ['message' => $e->getMessage()]);
            return ['entities' => []];
        }
    }

    protected function decodeJson(?string $text): ?array
    {
        if (! $text) return null;
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)) ?? $text);
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) return null;
        $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null;
    }
}
