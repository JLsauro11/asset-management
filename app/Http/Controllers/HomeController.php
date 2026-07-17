<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Employee;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        $totalAssets = Asset::count();

        $assignedAssets = Asset::where('status', 'Assigned')->count();

        $availableAssets = Asset::where('status', 'Available')->count();

        $maintenanceAssets = Asset::where('status', 'Under Maintenance')->count();

        $defectiveAssets = Asset::where('status', 'Defective')->count();

        $disposedAssets = Asset::where('status', 'Disposed')->count();

        $expiringWarranty = Asset::whereNotNull('warranty_end')
            ->whereBetween('warranty_end', [
                Carbon::today(),
                Carbon::today()->addDays(30)
            ])
            ->count();

        $totalBranches = Branch::count();
        $totalEmployees = Employee::count();
        $totalCategories = Category::count();

        $recentAssets = Asset::with(['category', 'branch'])
            ->latest()
            ->take(5)
            ->get();

        $warrantyAlerts = Asset::whereNotNull('warranty_end')
            ->whereBetween('warranty_end', [
                Carbon::today(),
                Carbon::today()->addDays(30)
            ])
            ->orderBy('warranty_end', 'asc')
            ->take(5)
            ->get();

        $categoryStats = Category::withCount('assets')->get();

        $categoryLabels = $categoryStats->pluck('category_name');
        $categoryData = $categoryStats->pluck('assets_count');

        $branchStats = Branch::withCount('assets')->get();

        $branchLabels = $branchStats->pluck('branch_name');
        $branchData = $branchStats->pluck('assets_count');

        return view('dashboard.index', compact(
            'totalAssets',
            'assignedAssets',
            'availableAssets',
            'maintenanceAssets',
            'expiringWarranty',
            'totalBranches',
            'totalEmployees',
            'totalCategories',
            'recentAssets',
            'warrantyAlerts',
            'categoryLabels',
            'categoryData',
            'branchLabels',
            'branchData',
            'defectiveAssets',
            'disposedAssets'
        ));
    }
}