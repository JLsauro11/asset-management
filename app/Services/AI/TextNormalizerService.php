<?php

namespace App\Services\AI;

class TextNormalizerService
{
    public function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = str_replace(['–', '—', '_'], ['-', '-', ' '], $text);
        $text = preg_replace('/[^\pL\pN\-\s\.\&]/u', ' ', $text) ?? $text;

        $aliases = [
            '/\bempleyados?\b/u' => 'employee',
            '/\bemployes?\b/u' => 'employee',
            '/\bemplyees?\b/u' => 'employee',
            '/\bemplyee\b/u' => 'employee',
            '/\btauhan\b/u' => 'employee',
            '/\bstaff\b/u' => 'employee',
            '/\bkategorya\b/u' => 'category',
            '/\bdepartamento\b/u' => 'department',
            '/\bposisyon\b/u' => 'position',
            '/\bsangay\b/u' => 'branch',
            '/\bmain branch\b/u' => 'main office',
            '/\bwalang gumagamit\b/u' => 'unassigned',
            '/\bwalang naka[ -]?assign\b/u' => 'unassigned',
            '/\bhindi naka[ -]?assign\b/u' => 'unassigned',
            '/\bnaka[ -]?assign\b/u' => 'assigned',
            '/\bmay gumagamit\b/u' => 'assigned',
            '/\bilan ang\b/u' => 'count',
            '/\bilang ng\b/u' => 'count',
            '/\bilang\b/u' => 'count',
            '/\bgaano karami\b/u' => 'count',
            '/\bshow\b/u' => 'list',
            '/\bipakita\b/u' => 'list',
            '/\bilista\b/u' => 'list',
            '/\baling\b/u' => 'list',
            '/\bano ano\b/u' => 'list',
        ];

        foreach ($aliases as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
