<?php

namespace App\Services\AI;

class CandidateExtractorService
{
    public function extract(string $message, ?string $entity, ?string $property): array
    {
        $text = trim($message);
        $candidates = [];

        if ($entity === 'branch' && $property === 'address') {
            $value = $this->extractAfterPatterns($text, [
                '/address ng\s+(.+)$/i',
                '/address ni\s+(.+)$/i',
                '/address sa\s+(.+)$/i',
                '/address of\s+(.+)$/i',
                '/location ng\s+(.+)$/i',
                '/location of\s+(.+)$/i',
            ]);

            if ($value) {
                $candidates['branch_name'] = $value;
            }
        }

        if ($entity === 'asset') {
            if (preg_match('/\bRS8-[A-Z0-9\-]+\b/i', $text, $matches)) {
                $candidates['asset_code'] = strtoupper($matches[0]);
            }
        }

        return $candidates;
    }

    protected function extractAfterPatterns(string $text, array $patterns): ?string
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = trim($matches[1]);
                $value = preg_replace('/[?.!]+$/', '', $value);

                return trim($value);
            }
        }

        return null;
    }
}