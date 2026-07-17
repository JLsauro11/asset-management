<?php

namespace App\Services\AI;

use App\Models\Asset;

class AssetTool
{
    public function countAssets(): string
    {
        $count = Asset::count();

        return "May total na {$count} assets sa system.";
    }

    public function countAssetsByBranch(string $branchName): string
    {
        $count = Asset::whereHas('branch', function ($q) use ($branchName) {
            $q->where('branch_name', $branchName);
        })->count();

        return "May {$count} asset sa {$branchName}.";
    }

    public function listAssetsByBranch(string $branchName): string
    {
        $assets = Asset::with(['branch', 'employee', 'category'])
            ->whereHas('branch', function ($q) use ($branchName) {
                $q->where('branch_name', $branchName);
            })
            ->get();

        if ($assets->isEmpty()) {
            return "Walang asset na nakita sa {$branchName}.";
        }

        $reply = "Assets sa {$branchName}:\n";

        foreach ($assets as $asset) {
            $assignedTo = optional($asset->employee)->fullname ?? 'Unassigned';

            $reply .= "- {$asset->asset_code} | {$asset->brand} {$asset->model} | {$asset->status} | Assigned to: {$assignedTo}\n";
        }

        return $reply;
    }

    public function countAssetsByStatus(string $status): string
    {
        $count = Asset::where('status', $status)->count();

        return "May {$count} asset na may status na {$status}.";
    }

    public function listAssetsByStatus(string $status): string
    {
        $assets = Asset::with(['branch', 'employee', 'category'])
            ->where('status', $status)
            ->get();

        if ($assets->isEmpty()) {
            return "Walang asset na may status na {$status}.";
        }

        $reply = "Assets with status {$status}:\n";

        foreach ($assets as $asset) {
            $branch = optional($asset->branch)->branch_name ?? 'No Branch';
            $assignedTo = optional($asset->employee)->fullname ?? 'Unassigned';

            $reply .= "- {$asset->asset_code} | {$asset->brand} {$asset->model} | {$branch} | Assigned to: {$assignedTo}\n";
        }

        return $reply;
    }
}