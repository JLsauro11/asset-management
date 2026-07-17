<?php

namespace App\Services\AI;

use App\Models\Asset;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AssetSpecificationQueryService
{
    /**
     * Answer asset specification questions directly from the database.
     * Returns null when the message is not a specification query so the
     * normal AI planning pipeline can continue without interference.
     */
    public function answer(string $message): ?array
    {
        $assetCode = $this->extractAssetCode($message);

        if (! $assetCode) {
            return null;
        }

        $asset = Asset::query()
            ->with(['category.specificationTypes', 'specifications.type'])
            ->whereRaw('LOWER(asset_code) = ?', [mb_strtolower($assetCode)])
            ->first();

        if (! $asset) {
            // Only claim the question when it clearly asks about specifications.
            if (! $this->containsSpecificationIntent($message, collect())) {
                return null;
            }

            return [
                'reply' => "Wala akong nakitang asset na may code na {$assetCode}.",
                'asset_code' => $assetCode,
                'query_type' => 'asset_not_found',
            ];
        }

        $specifications = $asset->specifications
            ->filter(fn ($specification) => $specification->type && filled($specification->value))
            ->sortBy(fn ($specification) => [
                $specification->type->sort_order ?? 0,
                $specification->type->name ?? '',
            ])
            ->values();

        if (! $this->containsSpecificationIntent($message, $asset->category?->specificationTypes ?? collect())) {
            return null;
        }

        $requestedType = $this->requestedSpecificationType($message, $asset->category?->specificationTypes ?? collect());

        if ($requestedType) {
            $match = $specifications->first(fn ($specification) =>
                (int) $specification->specification_type_id === (int) $requestedType->id
            );

            if (! $match) {
                return [
                    'reply' => "Walang nakalagay na {$requestedType->name} para sa {$asset->asset_code}.",
                    'asset_code' => $asset->asset_code,
                    'query_type' => 'single_specification',
                    'specification' => $requestedType->name,
                ];
            }

            return [
                'reply' => "Ang {$requestedType->name} ng {$asset->asset_code} ay {$match->value}.",
                'asset_code' => $asset->asset_code,
                'query_type' => 'single_specification',
                'specification' => $requestedType->name,
                'value' => $match->value,
            ];
        }

        if ($specifications->isEmpty()) {
            return [
                'reply' => "Wala pang naka-record na specifications para sa {$asset->asset_code}.",
                'asset_code' => $asset->asset_code,
                'query_type' => 'all_specifications',
            ];
        }

        $lines = $specifications->map(fn ($specification) =>
            '• '.$specification->type->name.': '.$specification->value
        )->implode("\n");

        $category = $asset->category?->category_name;
        $heading = $category
            ? "Narito ang specifications ng {$asset->asset_code} ({$category}):"
            : "Narito ang specifications ng {$asset->asset_code}:";

        return [
            'reply' => $heading."\n\n".$lines,
            'asset_code' => $asset->asset_code,
            'query_type' => 'all_specifications',
            'specifications' => $specifications->mapWithKeys(fn ($specification) => [
                $specification->type->name => $specification->value,
            ])->all(),
        ];
    }

    private function extractAssetCode(string $message): ?string
    {
        preg_match_all('/(?<![\pL\pN])([\pL\pN]+(?:-[\pL\pN]+)+)(?![\pL\pN])/u', $message, $matches);

        $candidates = collect($matches[1] ?? [])
            ->map(fn ($candidate) => trim($candidate, " \t\n\r\0\x0B.,!?;:'\"()[]{}"))
            ->filter()
            ->unique();

        foreach ($candidates as $candidate) {
            if (Asset::query()->whereRaw('LOWER(asset_code) = ?', [mb_strtolower($candidate)])->exists()) {
                return (string) $candidate;
            }
        }

        // Keep the first code-like token so a clear specs question can return
        // a useful "asset not found" response instead of a vague clarification.
        return $candidates->first();
    }

    private function containsSpecificationIntent(string $message, Collection $specifications): bool
    {
        $text = $this->normalize($message);

        $generalTerms = [
            'spec', 'specs', 'specification', 'specifications', 'component', 'components',
            'pc details', 'computer details', 'hardware', 'laman ng pc', 'build',
        ];

        foreach ($generalTerms as $term) {
            if ($this->containsTerm($text, $this->normalize($term))) {
                return true;
            }
        }

        foreach ($this->availableTypes($specifications) as $type) {
            foreach ($this->aliasesFor($type->name) as $alias) {
                if ($this->containsTerm($text, $this->normalize($alias))) {
                    return true;
                }
            }
        }

        return false;
    }

    private function requestedSpecificationType(string $message, Collection $specifications): mixed
    {
        $text = $this->normalize($message);
        $matches = [];

        foreach ($this->availableTypes($specifications) as $type) {
            foreach ($this->aliasesFor($type->name) as $alias) {
                $normalizedAlias = $this->normalize($alias);

                if ($this->containsTerm($text, $normalizedAlias)) {
                    $matches[] = [
                        'type' => $type,
                        'length' => mb_strlen($normalizedAlias),
                    ];
                }
            }
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, fn ($a, $b) => $b['length'] <=> $a['length']);

        return $matches[0]['type'];
    }

    private function availableTypes(Collection $specifications): Collection
    {
        return $specifications
            ->pluck('type')
            ->filter()
            ->unique('id')
            ->values();
    }

    private function aliasesFor(string $name): array
    {
        $normalized = $this->normalize($name);
        $aliases = [$name, $normalized];

        $knownAliases = [
            'processor' => ['cpu', 'procie', 'processor'],
            'ram' => ['ram', 'memory'],
            'gpu' => ['gpu', 'graphics card', 'video card'],
            'hdd' => ['hdd', 'hard drive', 'hard disk'],
            'ssd' => ['ssd', 'solid state drive'],
            'operating system' => ['operating system', 'os', 'windows'],
            'power supply' => ['power supply', 'psu'],
            'motherboard' => ['motherboard', 'mobo'],
            'monitor' => ['monitor', 'screen', 'display'],
        ];

        return array_values(array_unique(array_merge(
            $aliases,
            $knownAliases[$normalized] ?? []
        )));
    }

    private function normalize(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->replaceMatches('/[^\pL\pN]+/u', ' ')
            ->squish()
            ->toString();
    }

    private function containsTerm(string $text, string $term): bool
    {
        if ($term === '') {
            return false;
        }

        return preg_match('/(?:^|\s)'.preg_quote($term, '/').'(?:$|\s)/u', $text) === 1;
    }
}
