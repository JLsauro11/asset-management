<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Log;

class AiRouter
{
    public function __construct(
        protected GeminiQueryPlanner $planner,
        protected QueryValidationService $validator,
        protected DynamicQueryService $queryService,
        protected ResponseFormatterService $formatter,
        protected SystemKnowledgeService $knowledge,
        protected ConversationContextService $context,
        protected AssetSpecificationQueryService $assetSpecifications,
    ) {}

    public function handle(string $message): array
    {
        $message = trim($message);

        if ($message === '') {
            return ['reply' => 'Mag-type ng tanong tungkol sa RS8 Asset Management System.', 'source' => 'validation'];
        }

        try {
            $specificationAnswer = $this->assetSpecifications->answer($message);

            if ($specificationAnswer !== null) {
                $reply = $specificationAnswer['reply'];
                $this->context->recordClarification($message, $reply);

                return [
                    'reply' => $reply,
                    'source' => 'database',
                    'planner' => 'asset_specification_query',
                    'debug' => config('app.debug') ? [
                        'specification_query' => $specificationAnswer,
                    ] : null,
                ];
            }

            return $this->runPipeline($message, $this->planner->plan($message));
        } catch (\Throwable $firstError) {
            Log::error('Primary AI assistant pipeline failed', $this->errorContext($firstError));

            try {
                return $this->runPipeline($message, $this->planner->localPlan($message, 'router_recovery'));
            } catch (\Throwable $fallbackError) {
                Log::error('Fallback AI assistant pipeline failed', $this->errorContext($fallbackError));

                return [
                    'reply' => 'Hindi ko makuha ang sagot sa ngayon. Pakisubukan muli.',
                    'source' => 'error',
                    'debug' => config('app.debug') ? [
                        'primary_error' => $firstError->getMessage(),
                        'fallback_error' => $fallbackError->getMessage(),
                    ] : null,
                ];
            }
        }
    }

    public function resetConversation(): void
    {
        $this->context->reset();
    }

    private function runPipeline(string $message, array $rawPlan): array
    {
        $plan = $this->validator->validate($rawPlan, $message);

        if (($plan['operation'] ?? null) === 'system_guide') {
            $reply = $this->knowledge->answer($message, $plan['topic'] ?? null)
                ?? 'Wala pang available na system guide para sa tanong na iyon.';
            $this->context->recordClarification($message, $reply);

            return $this->response($reply, 'system_knowledge', $plan);
        }

        if (($plan['operation'] ?? null) === 'clarify') {
            $reply = $plan['clarification'] ?: 'Ano ang eksaktong module o record na gusto mong malaman?';
            $this->context->recordClarification($message, $reply);

            return $this->response($reply, 'clarification', $plan);
        }

        $result = $this->queryService->execute($plan);

        if (($result['handled'] ?? false) === true) {
            $reply = $this->formatter->format($result);
            $this->context->update($message, $plan, $result, $reply);

            return $this->response($reply, 'database', $plan);
        }

        $reply = $result['clarification']
            ?? $plan['clarification']
            ?? 'Hindi ko pa matukoy nang malinaw ang eksaktong record o detalye na kailangan.';
        $this->context->recordClarification($message, $reply);

        return $this->response($reply, 'clarification', $plan);
    }

    private function response(string $reply, string $source, array $plan): array
    {
        return [
            'reply' => $reply,
            'source' => $source,
            'planner' => $plan['planner'] ?? 'unknown',
            'debug' => config('app.debug') ? [
                'plan' => $plan,
                'context' => $this->context->plannerContext(),
            ] : null,
        ];
    }

    private function errorContext(\Throwable $error): array
    {
        return [
            'message' => $error->getMessage(),
            'exception' => get_class($error),
            'file' => $error->getFile(),
            'line' => $error->getLine(),
        ];
    }
}
