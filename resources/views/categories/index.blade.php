@extends('layout.app')

@section('title', 'Asset Categories')
@section('page-title', 'Asset Categories')

@section('content')

    <div class="page-content">
        <section class="section">

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Category Management</h4>

                    <button type="button"
                            class="btn btn-primary d-flex align-items-center gap-2"
                            id="btnAddCategory">
                        <i class="fas fa-plus"></i>
                        <span>Add Category</span>
                    </button>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                            <tr>
                                <th width="80">#</th>
                                <th>Icon</th>
                                <th>Category Name</th>
                                <th width="170">Action</th>
                            </tr>
                            </thead>

                            <tbody id="categoryTableBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    Loading categories...
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </section>
    </div>

    <!-- Category Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="categoryForm">
                @csrf

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <span id="modalTitle">Add Category</span>
                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" id="category_id">

                        <div class="mb-3">
                            <label class="form-label">
                                Category Name
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                   name="category_name"
                                   id="category_name"
                                   class="form-control">

                            <small class="text-danger error category_name_error"></small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Icon</label>

                            <input type="text"
                                   name="icon"
                                   id="icon"
                                   class="form-control"
                                   placeholder="fa-solid fa-laptop">

                            <small class="text-muted">
                                Example: <code>fa-solid fa-laptop</code>
                            </small>

                            <br>

                            <small class="text-danger error icon_error"></small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-light-secondary"
                                data-bs-dismiss="modal">
                            Close
                        </button>

                        <button type="submit"
                                class="btn btn-primary"
                                id="saveBtn">
                            Save Category
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {

        function loadCategories() {
            $.ajax({
                url: "{{ route('categories.data') }}",
                type: "GET",
                success: function (response) {
                    let rows = '';

                    if (response.categories.length === 0) {
                        rows = `
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    No categories found.
                                </td>
                            </tr>
                        `;
                    } else {
                        $.each(response.categories, function (index, category) {
                            let icon = category.icon
                                ? `<i class="${category.icon} fs-5"></i>`
                                : `<span class="text-muted">N/A</span>`;

                            rows += `
                                <tr id="categoryRow${category.id}">
                                    <td>${index + 1}</td>
                                    <td>${icon}</td>
                                    <td>${category.category_name}</td>
                                    <td>
                                        <button class="btn btn-sm btn-warning btnEdit"
                                                data-id="${category.id}"
                                                data-name="${category.category_name}"
                                                data-icon="${category.icon ?? ''}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button class="btn btn-sm btn-danger btnDelete" data-id="${category.id}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                    }

                    $('#categoryTableBody').html(rows);
                },
                error: function () {
                    $('#categoryTableBody').html(`
                        <tr>
                            <td colspan="4" class="text-center text-danger">
                                Failed to load categories.
                            </td>
                        </tr>
                    `);

                    Swal.fire({
                        icon: 'error',
                        title: 'Load Failed',
                        text: 'Failed to load categories.'
                    });
                }
            });
        }

        loadCategories();

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));

        function clearErrors() {
            $('.error').text('');
        }

        function resetForm() {
            $('#categoryForm')[0].reset();
            $('#category_id').val('');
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

        $('#btnAddCategory').click(function () {
            resetForm();
            $('#modalTitle').text('Add Category');
            $('#saveBtn').text('Save Category');
            categoryModal.show();
        });

        $('#categoryForm').submit(function (e) {
            e.preventDefault();

            clearErrors();

            let categoryId = $('#category_id').val();

            let url = categoryId
                ? "{{ route('categories.update', ':id') }}".replace(':id', categoryId)
                : "{{ route('categories.store') }}";

            let method = categoryId ? 'PUT' : 'POST';

            $('#saveBtn').prop('disabled', true).text('Saving...');

            Swal.fire({
                    title: 'Saving...',
                    text: 'Please wait while saving categories.',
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

                    categoryModal.hide();

                    showToast('success', response.message);

                    loadCategories();
                },

                error: function (xhr) {
                    Swal.close();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        $.each(errors, function (key, value) {
                            $('.' + key + '_error').text(value[0]);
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
                    $('#saveBtn').prop('disabled', false).text(categoryId ? 'Update Category' : 'Save Category');
                }
            });
        });

        $(document).on('click', '.btnEdit', function () {
            let id = $(this).data('id');
            let name = $(this).data('name');
            let icon = $(this).data('icon');

            resetForm();

            $('#modalTitle').text('Edit Category');
            $('#saveBtn').text('Update Category');

            $('#category_id').val(id);
            $('#category_name').val(name);
            $('#icon').val(icon);

            categoryModal.show();
        });

        $(document).on('click', '.btnDelete', function () {
            let id = $(this).data('id');
            let deleteUrl = "{{ route('categories.delete', ':id') }}".replace(':id', id);

            Swal.fire({
                title: 'Delete Category?',
                text: 'Once deleted, you cannot recover this categories!',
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

                        loadCategories();
                    },

                    error: function (xhr) {
                        let message = 'Unable to delete categories.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: message
                        });
                    }
                });
            }
        });
        });

    });
</script>
@endpush