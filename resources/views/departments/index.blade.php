@extends('layout.app')

@section('title', 'Departments')
@section('page-title', 'Departments')

@section('content')
    <div class="page-content">
        <section class="section">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Department Management</h4>
                    <button class="btn btn-primary d-flex align-items-center gap-2" id="btnAdd"><i
                                class="fas fa-plus"></i><span>Add Department</span></button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                            <tr>
                                <th width="80">#</th>
                                <th>Department Name</th>
                                <th width="140">Employees</th>
                                <th width="170">Action</th>
                            </tr>
                            </thead>
                            <tbody id="tableBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted">Loading...</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade" id="recordModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="recordForm">@csrf
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title" id="modalTitle">Add Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body"><input type="hidden" id="record_id">
                        <div class="mb-3"><label class="form-label">Department Name <span
                                        class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="department_name" name="department_name">
                            <small class="text-danger error department_name_error"></small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save Department</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        const modalElement = document.getElementById('recordModal');
        const modal = new bootstrap.Modal(modalElement);

        const routes = {
            data: "{{ route('departments.data') }}",
            store: "{{ route('departments.store') }}",
            update: "{{ route('departments.update', ':id') }}",
            delete: "{{ route('departments.delete', ':id') }}"
        };

        const esc = value => {
            return $('<div>').text(value ?? '').html();
        };

        function toast(icon, title) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                showCloseButton: true,
                timer: 2500
            });
        }

        function clearErrors() {
            $('.error').text('');
        }

        function resetForm() {
            $('#recordForm')[0].reset();
            $('#record_id').val('');
            clearErrors();
        }

        function loadData() {
            $('#tableBody').html(`
                <tr>
                    <td colspan="4" class="text-center text-muted">
                        Loading departments...
                    </td>
                </tr>
            `);

            $.get(routes.data)
                .done(response => {
                const records = response.departments ?? [];

            if (!records.length) {
                $('#tableBody').html(`
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    No departments found.
                                </td>
                            </tr>
                        `);

                return;
            }

            const rows = records.map((record, index) => {
                    const departmentName = esc(record.department_name);
            const employeeCount = record.employees_count ?? 0;

            return `
                            <tr>
                                <td>${index + 1}</td>

                                <td>${departmentName}</td>

                                <td>${employeeCount}</td>

                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-warning btnEdit"
                                        data-id="${record.id}"
                                        data-name="${departmentName}"
                                        title="Edit Department"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger btnDelete"
                                        data-id="${record.id}"
                                        title="Delete Department"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
        }).join('');

            $('#tableBody').html(rows);
        })
        .fail(xhr => {
                console.error('Failed to load departments:', xhr);

            $('#tableBody').html(`
                        <tr>
                            <td colspan="4" class="text-center text-danger">
                                Failed to load data.
                            </td>
                        </tr>
                    `);
        });
        }

        $('#btnAdd').on('click', function () {
            resetForm();

            $('#modalTitle').text('Add Department');
            $('#saveBtn').text('Save Department');

            modal.show();
        });

        $('#recordForm').on('submit', function (e) {
            e.preventDefault();

            clearErrors();

            const form = $(this);
            const id = $('#record_id').val();

            const url = id
                ? routes.update.replace(':id', id)
                : routes.store;

            const method = id ? 'PUT' : 'POST';

            $('#saveBtn')
                .prop('disabled', true)
                .text('Saving...');

            $.ajax({
                url: url,
                type: method,
                data: form.serialize()
            })
                .done(response => {
                modal.hide();

            toast(
                'success',
                response.message ?? 'Department saved successfully.'
            );

            loadData();
        })
            .fail(xhr => {
                if (
                    xhr.status === 422 &&
            xhr.responseJSON?.errors
            ) {
                Object.entries(xhr.responseJSON.errors)
                    .forEach(([key, messages]) => {
                    $(`.${key}_error`).text(messages[0]);
            });

                return;
            }

            Swal.fire(
                'Error',
                xhr.responseJSON?.message ?? 'Something went wrong.',
                'error'
            );
        })
            .always(() => {
                $('#saveBtn')
            .prop('disabled', false)
                .text(
                    id
                        ? 'Update Department'
                        : 'Save Department'
                );
        });
        });

        $(document).on('click', '.btnEdit', function () {
            resetForm();

            const id = $(this).data('id');
            const departmentName = $(this).data('name');

            $('#record_id').val(id);
            $('#department_name').val(departmentName);

            $('#modalTitle').text('Edit Department');
            $('#saveBtn').text('Update Department');

            modal.show();
        });

        $(document).on('click', '.btnDelete', function () {
            const id = $(this).data('id');

            Swal.fire({
                title: 'Delete Department?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel'
            }).then(result => {
                if (!result.isConfirmed) {
                return;
            }

            $.post(routes.delete.replace(':id', id))
                .done(response => {
                toast(
                'success',
                response.message ?? 'Department deleted successfully.'
            );

            loadData();
        })
            .fail(xhr => {
                Swal.fire(
                'Unable to Delete',
                xhr.responseJSON?.message ?? 'Something went wrong.',
                'error'
            );
        });
        });
        });

        loadData();
    });
</script>
@endpush
