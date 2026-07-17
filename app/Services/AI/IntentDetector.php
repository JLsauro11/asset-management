<?php

namespace App\Services\AI;

class IntentDetector
{
    public function __construct(protected TextNormalizerService $normalizer) {}

    public function detect(string $message): array
    {
        $text = $this->normalizer->normalize($message);

        return [
            'action' => $this->detectAction($text),
            'sort' => $this->detectSort($text),
        ];
    }

    private function detectAction(string $text): string
    {
        if ($this->hasAny($text, ['ano ang laman ng system', 'ano ang meron sa system', 'system overview', 'summary ng system', 'dashboard summary'])) {
            return 'overview';
        }

        if ($this->hasAny($text, ['per branch', 'bawat branch', 'by branch', 'per category', 'bawat category', 'by category', 'per department', 'bawat department', 'by department', 'per position', 'bawat position', 'by position', 'per status', 'bawat status', 'breakdown'])) {
            return 'breakdown';
        }

        if ($this->hasAny($text, ['ilan', 'count', 'total', 'how many', 'gaano karami', 'bilang ng'])) {
            return 'count';
        }

        if ($this->hasAny($text, ['list', 'ipakita', 'show', 'lahat', 'hanapin', 'pakita', 'find', 'search', 'anu ano', 'ano ano', 'sino sino'])) {
            return 'list';
        }

        if ($this->hasAny($text, ['ano ang', 'anong', 'sino', 'kailan', 'what is', 'who is', 'when is', 'saan'])) {
            return 'get_property';
        }

        return 'ask';
    }

    private function detectSort(string $text): ?string
    {
        if ($this->hasAny($text, ['pinakamarami', 'most', 'highest'])) {
            return 'desc';
        }
        if ($this->hasAny($text, ['pinakakaunti', 'least', 'lowest'])) {
            return 'asc';
        }
        if ($this->hasAny($text, ['latest', 'pinakabago', 'recent'])) {
            return 'latest';
        }
        if ($this->hasAny($text, ['oldest', 'pinakaluma'])) {
            return 'oldest';
        }

        return null;
    }

    private function hasAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }
}
