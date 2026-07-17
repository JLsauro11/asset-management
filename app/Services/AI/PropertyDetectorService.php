<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;

class PropertyDetectorService
{
    public function __construct(
        protected AiSchemaRegistry $schemaRegistry,
        protected TextNormalizerService $normalizer
    ) {}

    public function detect(string $message, ?string $entity = null): ?string
    {
        $schemas = $this->schemaRegistry->get();
        if (!$entity || !isset($schemas[$entity])) {
            return null;
        }

        $text = $this->normalizer->normalize($message);
        $matches = [];

        foreach (['fields', 'relationships'] as $section) {
            foreach (($schemas[$entity][$section] ?? []) as $name => $config) {
                foreach (($config['keywords'] ?? []) as $keyword) {
                    if ($this->normalizer->containsPhrase($text, $keyword)) {
                        $matches[] = [
                            'property' => $name,
                            'score' => ($config['priority'] ?? 0) + mb_strlen($keyword),
                        ];
                    }
                }
            }
        }

        usort($matches, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $matches[0]['property'] ?? null;
    }
}
