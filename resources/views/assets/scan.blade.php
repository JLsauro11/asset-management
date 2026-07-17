@extends('layouts.app')

@section('title', 'Asset QR Information')

@section('content')
    <div class="page-heading">
        <h3>Asset Information</h3>
    </div>

    <div class="card">
        <div class="card-body">
            <h4>{{ $asset->asset_code ?? 'Asset' }}</h4>

            <p><strong>Asset Code:</strong> {{ $asset->asset_code ?? 'N/A' }}</p>
            <p><strong>Category:</strong> {{ $asset->category->category_name ?? 'N/A' }}</p>
            <p><strong>Brand:</strong> {{ $asset->brand ?? 'N/A' }}</p>
            <p><strong>Model:</strong> {{ $asset->model ?? 'N/A' }}</p>
            <p><strong>Serial No:</strong> {{ $asset->serial_number ?? 'N/A' }}</p>
            <p><strong>Status:</strong> {{ $asset->status ?? 'N/A' }}</p>
            <p><strong>Branch:</strong> {{ $asset->branch->branch_name ?? 'N/A' }}</p>
            <p><strong>Assigned Employee:</strong> {{ $asset->employee->fullname ?? 'Unassigned' }}</p>
            <p><strong>Warranty:</strong> {{ $asset->warranty_start ?? 'N/A' }} to {{ $asset->warranty_end ?? 'N/A' }}</p>
            <p><strong>Remarks:</strong> {{ $asset->remarks ?? 'N/A' }}</p>
        </div>
    </div>
@endsection