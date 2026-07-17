@extends('layout.app')
@section('title', 'Employees')
@section('page-title', 'Employees')

@section('content')
<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="card-title mb-1">Employee Management</h4>
                    <small class="text-muted">Resigned employees are retained for audit history and can no longer receive new assets.</small>
                </div>
                <button class="btn btn-primary d-flex align-items-center gap-2" id="btnAddEmployee">
                    <i class="fas fa-plus"></i><span>Add Employee</span>
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                        <tr>
                            <th width="70">#</th>
                            <th>Employee No.</th>
                            <th>Full Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th>Current Assets</th>
                            <th width="150">Action</th>
                        </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                        <tr><td colspan="8" class="text-center text-muted">Loading employees...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="employeeModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="employeeForm">@csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="employee_id">

                    <div class="mb-3">
                        <label class="form-label">Employee No. <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="employee_no" name="employee_no">
                        <small class="text-danger error employee_no_error"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="fullname" name="fullname">
                        <small class="text-danger error fullname_error"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-select" id="department_id" name="department_id">
                            <option value="">Select Department</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->department_name }}</option>
                            @endforeach
                        </select>
                        <small class="text-danger error department_id_error"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Position</label>
                        <select class="form-select" id="position_id" name="position_id">
                            <option value="">Select Position</option>
                            @foreach($positions as $position)
                                <option value="{{ $position->id }}">{{ $position->position_name }}</option>
                            @endforeach
                        </select>
                        <small class="text-danger error position_id_error"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Employment Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="employment_status" name="employment_status">
                            <option value="Active">Active</option>
                            <option value="Resigned">Resigned</option>
                        </select>
                        <small class="text-danger error employment_status_error"></small>
                    </div>

                    <div class="mb-3 d-none" id="resignationDateGroup">
                        <label class="form-label">Resignation Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="resignation_date" name="resignation_date">
                        <small class="text-danger error resignation_date_error"></small>
                        <small class="text-muted d-block mt-1">Saving as Resigned automatically returns all currently assigned assets and changes normal Assigned assets to Available.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Employee</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    const modal = new bootstrap.Modal(document.getElementById('employeeModal'));

    function esc(value) { return $('<div>').text(value == null ? '' : value).html(); }
    function clearErrors() { $('.error').text(''); }
    function toast(icon, title) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon,
            title,
            showConfirmButton: false,
            showCloseButton: true,
            timer: 2500
        });
    }
    function updateStatusFields() {
        const resigned = $('#employment_status').val() === 'Resigned';
        $('#resignationDateGroup').toggleClass('d-none', !resigned);
        if (!resigned) $('#resignation_date').val('');
    }
    function resetForm() {
        $('#employeeForm')[0].reset();
        $('#employee_id').val('');
        $('#employment_status').val('Active');
        clearErrors();
        updateStatusFields();
    }

    function loadEmployees() {
        $.get("{{ route('employees.data') }}").done(function (response) {
            const items = response.employees || [];
            if (!items.length) {
                $('#employeeTableBody').html('<tr><td colspan="8" class="text-center text-muted">No employees found.</td></tr>');
                return;
            }

            const rows = items.map(function (employee, index) {
                const department = employee.department ? employee.department.department_name : '-';
                const position = employee.position ? employee.position.position_name : '-';
                const resigned = employee.employment_status === 'Resigned';
                const badge = resigned
                    ? '<span class="badge bg-secondary">Resigned</span>'
                    : '<span class="badge bg-success">Active</span>';
                const date = resigned && employee.resignation_date
                    ? `<div class="small text-muted mt-1">
        <i class="bi bi-calendar-event"></i>
        ${new Date(employee.resignation_date).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    })}
      </div>`
                    : '';
                return `<tr>
                    <td>${index + 1}</td>
                    <td>${esc(employee.employee_no)}</td>
                    <td>${esc(employee.fullname)}</td>
                    <td>${esc(department)}</td>
                    <td>${esc(position)}</td>
                    <td>${badge}${date}</td>
                    <td>${employee.assets_count || 0}</td>
                    <td>
                        <button type="button" class="btn btn-sm btn-warning btnEdit" data-id="${employee.id}"><i class="bi bi-pencil-square"></i></button>
                        <button type="button" class="btn btn-sm btn-danger btnDelete" data-id="${employee.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`;
            }).join('');

            $('#employeeTableBody').html(rows);
        }).fail(function () {
            Swal.fire('Error', 'Failed to load employees.', 'error');
        });
    }

    $('#employment_status').on('change', updateStatusFields);

    $('#btnAddEmployee').on('click', function () {
        resetForm();
        $('#modalTitle').text('Add Employee');
        $('#saveBtn').text('Save Employee');
        modal.show();
    });

    $('#employeeForm').on('submit', function (event) {
        event.preventDefault();
        clearErrors();

        const id = $('#employee_id').val();
        const isResigning = id && $('#employment_status').val() === 'Resigned';

        const save = function () {
            const url = id
                ? "{{ route('employees.update', ':id') }}".replace(':id', id)
                : "{{ route('employees.store') }}";

            $('#saveBtn').prop('disabled', true).text('Saving...');

            $.ajax({
                url,
                type: id ? 'PUT' : 'POST',
                data: $('#employeeForm').serialize(),
                headers: { 'Accept': 'application/json' }
            }).done(function (response) {
                modal.hide();
                toast('success', response.message);
                loadEmployees();
            }).fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    Object.entries(xhr.responseJSON.errors).forEach(([field, messages]) => $('.' + field + '_error').text(messages[0]));
                    return;
                }
                Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong.', 'error');
            }).always(function () {
                $('#saveBtn').prop('disabled', false).text(id ? 'Update Employee' : 'Save Employee');
            });
        };

        if (isResigning) {
            Swal.fire({
                title: 'Mark employee as resigned?',
                text: 'All currently assigned assets will be returned automatically and the assignment history will be preserved.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, process resignation',
                cancelButtonText: 'Cancel'
            }).then(result => { if (result.isConfirmed) save(); });
        } else {
            save();
        }
    });

    $(document).on('click', '.btnEdit', function () {
        const id = $(this).data('id');
        resetForm();
        $.get("{{ route('employees.show', ':id') }}".replace(':id', id)).done(function (employee) {
            $('#employee_id').val(employee.id);
            $('#employee_no').val(employee.employee_no);
            $('#fullname').val(employee.fullname);
            $('#department_id').val(employee.department_id || '');
            $('#position_id').val(employee.position_id || '');
            $('#employment_status').val(employee.employment_status || 'Active');
            const resignationDate = employee.resignation_date
                ? employee.resignation_date.substring(0, 10)
                : '';

            $('#resignation_date').val(resignationDate);
            updateStatusFields();
            $('#modalTitle').text('Edit Employee');
            $('#saveBtn').text('Update Employee');
            modal.show();
        }).fail(function (xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Unable to load employee information.', 'error');
        });
    });

    $(document).on('click', '.btnDelete', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Delete employee?',
            text: 'Employees with current or historical asset assignments cannot be deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post("{{ route('employees.delete', ':id') }}".replace(':id', id))
                .done(response => { toast('success', response.message); loadEmployees(); })
                .fail(xhr => Swal.fire('Unable to Delete', xhr.responseJSON?.message || 'Something went wrong.', 'error'));
        });
    });

    loadEmployees();
});
</script>
@endpush
