@extends('layout.app')

@section('title', 'Asset List')
@section('page-title', 'Asset List')

@section('content')

    <div class="page-content">
        <section class="section">

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Asset Management</h4>

                    <button type="button"
                            class="btn btn-primary d-flex align-items-center justify-content-center gap-2"
                            id="btnAddAsset">
                        <i class="fas fa-plus"></i>
                        <span>Add Asset</span>
                    </button>
                </div>

                <div class="card-body">

                    <div id="alertBox"></div>

                    <div class="table-responsive">
                        <table class="table table-hover table-striped" id="assetsTable">
                            <thead>
                            <tr>
                                <th>Asset Code</th>
                                <th>Category</th>
                                <th>Brand / Model</th>
                                <th>Serial No.</th>
                                <th>Assigned Employee</th>
                                <th>Branch</th>
                                <th>Status</th>
                                <th width="170">Action</th>
                            </tr>
                            </thead>
                            <tbody id="assetsTableBody">
                            <tr>
                                <td colspan="8" class="text-center text-muted">Loading assets...</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

        </section>
    </div>

    <!-- Asset Modal -->
    <div class="modal fade" id="assetModal" tabindex="-1" aria-labelledby="assetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form id="assetForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <span id="modalTitle">Add Asset</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" id="asset_id">

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label>Asset Code</label>
                                <input type="text"
                                       id="asset_code"
                                       class="form-control bg-light"
                                       placeholder="Generated automatically after saving"
                                       readonly>
                                <small class="text-muted">
                                    Based on the selected category.
                                </small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-danger error category_id_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-select">
                                    <option value="Available">Available</option>
                                    <option value="Assigned">Assigned</option>
                                    <option value="Under Maintenance">Under Maintenance</option>
                                    <option value="Defective">Defective</option>
                                    <option value="Disposed">Disposed</option>
                                </select>
                                <small class="text-danger error status_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Brand</label>
                                <input type="text" name="brand" id="brand" class="form-control">
                                <small class="text-danger error brand_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Model</label>
                                <input type="text" name="model" id="model" class="form-control">
                                <small class="text-danger error model_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Serial Number</label>
                                <input type="text" name="serial_number" id="serial_number" class="form-control">
                                <small class="text-danger error serial_number_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Branch <span class="text-danger">*</span></label>
                                <select name="branch_id" id="branch_id" class="form-select">
                                    <option value="">Select Branch</option>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-danger error branch_id_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Current Assigned Employee</label>
                                <select name="employee_id" id="employee_id" class="form-select">
                                    <option value="">Unassigned / Available</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->fullname }} ({{ $employee->employee_no }})</option>
                                    @endforeach
                                </select>
                                <small class="text-danger error employee_id_error"></small>
                                <small class="text-muted d-block">Only active employees can receive assets. Former users remain in assignment history.</small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Purchase Date</label>
                                <input type="date" name="purchase_date" id="purchase_date" class="form-control">
                                <small class="text-danger error purchase_date_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Warranty Start</label>
                                <input type="date" name="warranty_start" id="warranty_start" class="form-control">
                                <small class="text-danger error warranty_start_error"></small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Warranty End</label>
                                <input type="date" name="warranty_end" id="warranty_end" class="form-control">
                                <small class="text-danger error warranty_end_error"></small>
                            </div>

                            <div class="col-md-12 mb-3 d-none" id="specificationsSection">
                                <div class="card border">
                                    <div class="card-header bg-light py-3">
                                        <h6 class="mb-0"><i class="bi bi-cpu me-2"></i><span id="specificationsTitle">Asset Specifications</span></h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row" id="specificationFields"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label>Remarks</label>
                                <textarea name="remarks" id="remarks" class="form-control" rows="3"></textarea>
                                <small class="text-danger error remarks_error"></small>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save Asset</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="viewAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5>Asset Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body" id="assetDetails">
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {

        function esc(value) {
            return $('<div>').text(value == null ? '' : value).html();
        }

        function loadAssets() {
            $.ajax({
                url: "{{ route('assets.data') }}",
                type: "GET",
                success: function (response) {
                    let rows = '';

                    if (response.assets.length === 0) {
                        rows = `
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No assets found.</td>
                                </tr>
                            `;
                    } else {
                        $.each(response.assets, function (index, asset) {
                            let category = asset.category ? asset.category.category_name : 'N/A';
                            let employee = asset.employee ? asset.employee.fullname : 'Unassigned';
                            let branch = asset.branch ? asset.branch.branch_name : 'N/A';
                            let brandModel = `${asset.brand ?? 'N/A'} ${asset.model ? ' / ' + asset.model : ''}`;

                            let badgeClass = 'danger';

                            if (asset.status === 'Available') {
                                badgeClass = 'success';
                            } else if (asset.status === 'Assigned') {
                                badgeClass = 'primary';
                            } else if (asset.status === 'Under Maintenance') {
                                badgeClass = 'warning';
                            }

                            rows += `
                                    <tr id="assetRow${asset.id}">
                                        <td>${asset.asset_code}</td>
                                        <td>${category}</td>
                                        <td>${brandModel}</td>
                                        <td>${asset.serial_number ?? 'N/A'}</td>
                                        <td>${employee}</td>
                                        <td>${branch}</td>
                                        <td>
                                            <span class="badge bg-${badgeClass}">
                                                ${asset.status}
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-dark btnQRCode" data-id="${asset.id}">
                                                <i class="bi bi-qr-code"></i>
                                            </button>

                                            <button class="btn btn-sm btn-info btnView" data-id="${asset.id}">
                                                <i class="bi bi-eye"></i>
                                            </button>

                                            <button class="btn btn-sm btn-warning btnEdit" data-id="${asset.id}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button class="btn btn-sm btn-danger btnDelete" data-id="${asset.id}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                `;
                        });
                    }

                    $('#assetsTableBody').html(rows);
                },
                error: function () {
                    $('#assetsTableBody').html(`
                            <tr>
                                <td colspan="8" class="text-center text-danger">
                                    Failed to load assets.
                                </td>
                            </tr>
                        `);

                    Swal.fire({
                        icon: 'error',
                        title: 'Load Failed',
                        text: 'Failed to load assets.'
                    });
                }
            });
        }

        loadAssets();

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let assetModal = new bootstrap.Modal(document.getElementById('assetModal'));
        let viewAssetModal = new bootstrap.Modal(document.getElementById('viewAssetModal'));

        function clearErrors() {
            $('.error').text('');
        }

        function resetForm() {
            $('#assetForm')[0].reset();
            $('#asset_id').val('');
            $('#asset_code').val('');
            $('#specificationFields').empty();
            $('#specificationsSection').addClass('d-none');
            clearErrors();
        }

        function showToast(icon, message) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: message,
                showConfirmButton: false,
                showCloseButton: true,
                timer: 2500
            });
        }

        $('#btnAddAsset').click(function () {
            resetForm();
            $('#modalTitle').text('Add Asset');
            $('#saveBtn').text('Save Asset');
            assetModal.show();
        });

        function renderSpecificationFields(types, values = {}) {
            const container = $('#specificationFields');
            container.empty();

            if (!types.length) {
                $('#specificationsSection').addClass('d-none');
                return;
            }

            types.forEach(function (type) {
                const requiredMark = type.is_required ? '<span class="text-danger">*</span>' : '';
                const value = values[type.id] ?? '';
                container.append(`
                    <div class="col-md-6 mb-3">
                        <label>${esc(type.name)} ${requiredMark}</label>
                        <input type="${esc(type.input_type || 'text')}"
                               name="specifications[${type.id}]"
                               class="form-control specification-input"
                               data-type-id="${type.id}"
                               value="${esc(value)}"
                               placeholder="${esc(type.placeholder || '')}">
                        <small class="text-danger error specification_error_${type.id}"></small>
                    </div>
                `);
            });

            $('#specificationsSection').removeClass('d-none');
        }

        function loadCategorySpecifications(categoryId, values = {}) {
            if (!categoryId) {
                renderSpecificationFields([]);
                return $.Deferred().resolve().promise();
            }

            return $.ajax({
                url: "{{ route('categories.specifications', ':id') }}".replace(':id', categoryId),
                type: 'GET',
                success: function (response) {
                    renderSpecificationFields(response.specifications || [], values);
                },
                error: function () {
                    renderSpecificationFields([]);
                    Swal.fire({
                        icon: 'error',
                        title: 'Unable to Load Specifications',
                        text: 'The category specification fields could not be loaded.'
                    });
                }
            });
        }

        $('#category_id').on('change', function () {
            const categoryId = $(this).val();
            const categoryName = $('#category_id option:selected').text().trim();

            loadCategorySpecifications(categoryId);

            if ($('#asset_id').val()) {
                return;
            }

            if (!categoryId || categoryName === 'Select Category') {
                $('#asset_code').val('');
                return;
            }

            const categorySegment = categoryName
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toUpperCase()
                .replace(/[^A-Z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');

            $('#asset_code').val('RS8-' + (categorySegment || 'ASSET') + '-AUTO');
        });


        function synchronizeAssignmentFields() {
            const hasEmployee = Boolean($('#employee_id').val());
            const status = $('#status').val();

            if (status === 'Available' || status === 'Assigned') {
                $('#status').val(hasEmployee ? 'Assigned' : 'Available');
            }
        }

        $('#employee_id').on('change', synchronizeAssignmentFields);
        $('#status').on('change', function () {
            if ($(this).val() === 'Available') {
                $('#employee_id').val('');
            }
            synchronizeAssignmentFields();
        });

        $('#assetForm').submit(function (e) {
            e.preventDefault();

            clearErrors();

            let assetId = $('#asset_id').val();
            let url = assetId
                ? "{{ route('assets.update', ':id') }}".replace(':id', assetId)
                : "{{ route('assets.store') }}";

            let method = assetId ? 'PUT' : 'POST';

            $('#saveBtn').prop('disabled', true).text('Saving...');

            Swal.fire({
                    title: 'Saving...',
                    text: 'Please wait while saving asset.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                    Swal.showLoading();
        }
        });

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),

                success: function (response) {
                    Swal.close();

                    assetModal.hide();

                    showToast('success', response.message);

                    loadAssets();
                },

                error: function (xhr) {
                    Swal.close();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        $.each(errors, function (key, value) {
                            if (key.startsWith('specifications.')) {
                                const typeId = key.split('.')[1];
                                $('.specification_error_' + typeId).text(value[0]);
                            } else {
                                $('.' + key + '_error').text(value[0]);
                            }
                        });

                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: 'Please check the required fields.'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Something went wrong. Please try again.'
                        });
                    }
                },

                complete: function () {
                    $('#saveBtn').prop('disabled', false).text(assetId ? 'Update Asset' : 'Save Asset');
                }
            });
        });

        $(document).on('click', '.btnEdit', function () {
            let id = $(this).data('id');

            resetForm();
            $('#modalTitle').text('Edit Asset');
            $('#saveBtn').text('Update Asset');

            $.ajax({
                url: "{{ route('assets.show', ':id') }}".replace(':id', id),
                type: 'GET',
                success: function (asset) {
                    $('#asset_id').val(asset.id);
                    $('#asset_code').val(asset.asset_code);
                    $('#category_id').val(asset.category_id);
                    $('#branch_id').val(asset.branch_id);
                    $('#employee_id').val(asset.employee_id);
                    $('#brand').val(asset.brand);
                    $('#model').val(asset.model);
                    $('#serial_number').val(asset.serial_number);
                    $('#purchase_date').val(asset.purchase_date);
                    $('#warranty_start').val(asset.warranty_start);
                    $('#warranty_end').val(asset.warranty_end);
                    $('#status').val(asset.status);
                    $('#remarks').val(asset.remarks);

                    const specificationValues = {};
                    (asset.specifications || []).forEach(function (specification) {
                        specificationValues[specification.specification_type_id] = specification.value;
                    });

                    loadCategorySpecifications(asset.category_id, specificationValues).always(function () {
                        assetModal.show();
                    });
                },
                error: function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to load asset details.'
                    });
                }
            });
        });


        function formatAssignmentHistory(history) {
            if (!history.length) {
                return '<p class="text-muted mb-0">No assignment history yet.</p>';
            }

            const rows = history.map(function (item) {
                const employee = item.employee?.fullname || 'Unknown employee';
                const assigned = item.assigned_at ? new Date(item.assigned_at).toLocaleString() : 'N/A';
                const returned = item.returned_at ? new Date(item.returned_at).toLocaleString() : 'Currently assigned';
                const reason = item.return_reason || '-';
                return `<tr>
                    <td>${esc(employee)}</td>
                    <td>${esc(assigned)}</td>
                    <td>${esc(returned)}</td>
                    <td>${esc(reason)}</td>
                </tr>`;
            }).join('');

            return `<div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Employee</th><th>Assigned</th><th>Returned</th><th>Reason</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
        }

        function formatSpecifications(specifications) {
            if (!specifications || !specifications.length) {
                return '<p class="text-muted mb-0">No additional specifications recorded.</p>';
            }

            const rows = specifications.map(function (specification) {
                return `<tr>
                    <th style="width: 35%">${esc(specification.type?.name || 'Specification')}</th>
                    <td>${esc(specification.value || 'N/A')}</td>
                </tr>`;
            }).join('');

            return `<div class="table-responsive">
                <table class="table table-sm table-bordered mb-0"><tbody>${rows}</tbody></table>
            </div>`;
        }

        $(document).on('click', '.btnView', function () {
            let id = $(this).data('id');

            $.ajax({
                url: "{{ route('assets.show', ':id') }}".replace(':id', id),
                type: 'GET',
                success: function (asset) {
                    $('#assetDetails').html(`
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Asset Code:</strong> ${asset.asset_code ?? ''}</p>
                                    <p><strong>Category:</strong> ${asset.category?.category_name ?? 'N/A'}</p>
                                    <p><strong>Brand:</strong> ${asset.brand ?? 'N/A'}</p>
                                    <p><strong>Model:</strong> ${asset.model ?? 'N/A'}</p>
                                    <p><strong>Serial Number:</strong> ${asset.serial_number ?? 'N/A'}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Assigned Employee:</strong> ${asset.employee?.fullname ?? 'Unassigned'}</p>
                                    <p><strong>Branch:</strong> ${asset.branch?.branch_name ?? 'N/A'}</p>
                                    <p><strong>Status:</strong> ${asset.status ?? 'N/A'}</p>
                                    <p><strong>Purchase Date:</strong> ${asset.purchase_date ?? 'N/A'}</p>
                                    <p><strong>Warranty:</strong> ${asset.warranty_start ?? 'N/A'} to ${asset.warranty_end ?? 'N/A'}</p>
                                </div>
                                <div class="col-md-12">
                                    <p><strong>Remarks:</strong><br>${asset.remarks ?? 'N/A'}</p>
                                </div>
                                <div class="col-md-12">
                                    <hr>
                                    <h6>Specifications</h6>
                                    ${formatSpecifications(asset.specifications || [])}
                                </div>
                                <div class="col-md-12">
                                    <hr>
                                    <h6>Assignment History</h6>
                                    ${formatAssignmentHistory(asset.assignment_history || [])}
                                </div>
                            </div>
                        `);

                    viewAssetModal.show();
                },
                error: function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to view asset details.'
                    });
                }
            });
        });

        $(document).on('click', '.btnDelete', function () {
            let id = $(this).data('id');
            let deleteUrl = "{{ route('assets.delete', ':id') }}".replace(':id', id);

            Swal.fire({
                title: 'Delete Asset?',
                text: 'Once deleted, you cannot recover this asset!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });

                        loadAssets();
                    },
                    error: function (xhr) {
                        console.log(xhr.responseText);

                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: 'Unable to delete asset.'
                        });
                    }
                });
            }
        });
        });

        $(document).on('click', '.btnQRCode', function () {
            let id = $(this).data('id');
            window.open(`{{ url('/assets') }}/${id}/qr-print`, '_blank');
        });
    });
</script>
@endpush