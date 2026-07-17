<?php

namespace App\Services\AI;

use App\Models\Branch;

class BranchTool
{
    public function countBranches(): string
    {
        $count = Branch::count();

        return "May {$count} branches sa system.";
    }

    public function listBranches(): string
    {
        $branches = Branch::orderBy('branch_name')->pluck('branch_name');

        if ($branches->isEmpty()) {
            return "Wala pang branch na naka-register sa system.";
        }

        $reply = "Ito ang mga branches natin:\n";

        foreach ($branches as $branch) {
            $reply .= "- {$branch}\n";
        }

        return $reply;
    }

    public function unknownBranch(string $branchName): string
    {
        $branches = Branch::orderBy('branch_name')->pluck('branch_name');

        $reply = "Hindi ko makita ang branch na \"{$branchName}\" sa system.\n\n";

        if ($branches->isNotEmpty()) {
            $reply .= "Available branches:\n";

            foreach ($branches as $branch) {
                $reply .= "- {$branch}\n";
            }
        }

        return $reply;
    }
}