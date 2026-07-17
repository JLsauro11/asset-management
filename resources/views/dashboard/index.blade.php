@extends('layout.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

    <div class="page-content">
        <section class="row">

            {{-- LEFT CONTENT --}}
            <div class="col-12 col-lg-9">

                {{-- SUMMARY CARDS --}}
                <section class="row">

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <div class="stats-icon blue">
                                            <i class="fas fa-desktop"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <h6 class="text-muted font-semibold">Total Assets</h6>
                                        <h6 class="font-extrabold mb-0">{{ $totalAssets ?? 0 }}</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <div class="stats-icon green">
                                            <i class="fas fa-user-check"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <h6 class="text-muted font-semibold">Assigned</h6>
                                        <h6 class="font-extrabold mb-0">{{ $assignedAssets ?? 0 }}</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <div class="stats-icon purple">
                                            <i class="fas fa-box-open"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <h6 class="text-muted font-semibold">Available</h6>
                                        <h6 class="font-extrabold mb-0">{{ $availableAssets ?? 0 }}</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <div class="stats-icon red">
                                            <i class="fas fa-tools"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <h6 class="text-muted font-semibold">Maintenance</h6>
                                        <h6 class="font-extrabold mb-0">{{ $maintenanceAssets ?? 0 }}</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </section>

                {{-- SECOND SUMMARY --}}
                <section class="row">

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <h6 class="text-muted">Warranty Expiring</h6>
                                <h3 class="font-extrabold text-warning">{{ $expiringWarranty ?? 0 }}</h3>
                                <small>Within 30 days</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <h6 class="text-muted">Branches</h6>
                                <h3 class="font-extrabold text-primary">{{ $totalBranches ?? 0 }}</h3>
                                <small>Active branches</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <h6 class="text-muted">Employees</h6>
                                <h3 class="font-extrabold text-success">{{ $totalEmployees ?? 0 }}</h3>
                                <small>Registered employees</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-lg-3 col-md-6">
                        <div class="card">
                            <div class="card-body px-4 py-4">
                                <h6 class="text-muted">Categories</h6>
                                <h3 class="font-extrabold text-danger">{{ $totalCategories ?? 0 }}</h3>
                                <small>Asset categories</small>
                            </div>
                        </div>
                    </div>

                </section>

                {{-- CHARTS --}}
                <section class="row">

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h4>Assets by Category</h4>
                            </div>
                            <div class="card-body">
                                <div id="assets-category-chart"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h4>Assets per Branch</h4>
                            </div>
                            <div class="card-body">
                                <div id="assets-branch-chart"></div>
                            </div>
                        </div>
                    </div>

                </section>

                {{-- RECENT ASSETS --}}
                <section class="row">

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h4>Recently Added Assets</h4>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                        <tr>
                                            <th>Asset Code</th>
                                            <th>Category</th>
                                            <th>Brand</th>
                                            <th>Branch</th>
                                        </tr>
                                        </thead>

                                        <tbody>
                                        @forelse($recentAssets ?? [] as $asset)
                                            <tr>
                                                <td>
                                                <span class="badge bg-primary">
                                                    {{ $asset->asset_code }}
                                                </span>
                                                </td>
                                                <td>{{ $asset->category->category_name ?? 'N/A' }}</td>
                                                <td>{{ $asset->brand ?? 'N/A' }}</td>
                                                <td>{{ $asset->branch->branch_name ?? 'N/A' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">
                                                    No recent assets found.
                                                </td>
                                            </tr>
                                        @endforelse
                                        </tbody>

                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </section>

            </div>

            {{-- RIGHT SIDEBAR --}}
            <div class="col-12 col-lg-3">

                {{-- QUICK ACTIONS --}}
                <div class="card">
                    <div class="card-header">
                        <h4>Quick Actions</h4>
                    </div>

                    <div class="card-body d-grid gap-2">

                        <a href="{{ url('/assets') }}" class="btn btn-primary">
                            <i class="fas fa-plus-circle"></i>
                            Add / Manage Assets
                        </a>

                        <a href="{{ url('/categories') }}" class="btn btn-info">
                            <i class="fas fa-tags"></i>
                            Categories
                        </a>

                        <a href="{{ url('/branches') }}" class="btn btn-success">
                            <i class="fas fa-building"></i>
                            Branches
                        </a>

                        <a href="{{ url('/employees') }}" class="btn btn-warning">
                            <i class="fas fa-users"></i>
                            Employees
                        </a>

                    </div>
                </div>

                {{-- WARRANTY ALERTS --}}
                <div class="card">
                    <div class="card-header">
                        <h4>Warranty Alerts</h4>
                    </div>

                    <div class="card-body">

                        @forelse($warrantyAlerts ?? [] as $asset)

                            <div class="d-flex align-items-start mb-3 border-bottom pb-3">

                                <div class="avatar bg-warning me-3">
                                <span class="avatar-content">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </span>
                                </div>

                                <div>
                                    <h6 class="mb-1">
                                        {{ $asset->asset_code }}
                                    </h6>

                                    <small class="text-muted">
                                        {{ $asset->brand }} {{ $asset->model }}
                                    </small>

                                    <br>

                                    <small class="text-danger">
                                        Ends:
                                        {{ \Carbon\Carbon::parse($asset->warranty_end)->format('M d, Y') }}
                                    </small>
                                </div>

                            </div>

                        @empty

                            <p class="text-muted mb-0">
                                No warranty alerts.
                            </p>

                        @endforelse

                    </div>
                </div>

                {{-- ASSET STATUS --}}
                <div class="card">
                    <div class="card-header">
                        <h4>Asset Status</h4>
                    </div>

                    <div class="card-body">
                        <div id="asset-status-chart"></div>
                    </div>
                </div>

            </div>

        </section>
    </div>

@endsection

@push('scripts')
<script>
    let categoryLabels = @json($categoryLabels ?? []);
    let categoryData = @json($categoryData ?? []);

    let branchLabels = @json($branchLabels ?? []);
    let branchData = @json($branchData ?? []);

    let statusLabels = [
        'Assigned',
        'Available',
        'Under Maintenance',
        'Defective',
        'Disposed'
    ];

    let statusData = [
        {{ $assignedAssets }},
        {{ $availableAssets }},
        {{ $maintenanceAssets }},
        {{ $defectiveAssets }},
        {{ $disposedAssets }}
    ];

    let categoryOptions = {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false
            }
        },
        series: [{
            name: 'Assets',
            data: categoryData
        }],
        xaxis: {
            categories: categoryLabels
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                columnWidth: '45%'
            }
        },
        dataLabels: {
            enabled: false
        }
    };

    let branchOptions = {
        chart: {
            type: 'bar',
            height: 300,
            toolbar: {
                show: false
            }
        },
        series: [{
            name: 'Assets',
            data: branchData
        }],
        xaxis: {
            categories: branchLabels
        },
        plotOptions: {
            bar: {
                horizontal: true,
                borderRadius: 6
            }
        },
        dataLabels: {
            enabled: false
        }
    };

    let statusOptions = {
        chart: {
            type: 'donut',
            height: 280
        },
        series: statusData,
        labels: statusLabels,
        legend: {
            position: 'bottom'
        },
        dataLabels: {
            enabled: true
        }
    };

    if (document.querySelector("#assets-category-chart")) {
        new ApexCharts(document.querySelector("#assets-category-chart"), categoryOptions).render();
    }

    if (document.querySelector("#assets-branch-chart")) {
        new ApexCharts(document.querySelector("#assets-branch-chart"), branchOptions).render();
    }

    if (document.querySelector("#asset-status-chart")) {
        new ApexCharts(document.querySelector("#asset-status-chart"), statusOptions).render();
    }
</script>
@endpush