<?php

namespace App\Services\AI;

use App\Models\Asset;

class WarrantyTool
{
    public function countExpiring(int $days = 30): string
    {
        $count = Asset::whereNotNull('warranty_end')
            ->whereBetween('warranty_end', [
                now()->toDateString(),
                now()->addDays($days)->toDateString()
            ])
            ->count();

        return "May {$count} asset na malapit nang mag-expire ang warranty sa loob ng {$days} days.";
    }

    public function listExpiring(int $days = 30): string
    {
        $assets = Asset::with(['branch', 'employee', 'category'])
            ->whereNotNull('warranty_end')
            ->whereBetween('warranty_end', [
                now()->toDateString(),
                now()->addDays($days)->toDateString()
            ])
            ->orderBy('warranty_end')
            ->get();

        if ($assets->isEmpty()) {
            return "Walang asset na malapit nang mag-expire ang warranty sa loob ng {$days} days.";
        }

        $reply = "Warranty expiring within {$days} days:\n";

        foreach ($assets as $asset) {
            $branch = optional($asset->branch)->branch_name ?? 'No Branch';
            $reply .= "- {$asset->asset_code} | {$asset->brand} {$asset->model} | {$branch} | Warranty End: {$asset->warranty_end}\n";
        }

        return $reply;
    }
}