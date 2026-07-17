@extends('layout.app')

@section('title', 'Branches')
@section('page-title', 'Branches')

@section('content')

    <div class="page-content">
        <section class="section">

            <div class="card">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Branch Management</h4>

                    <button type="button"
                            class="btn btn-primary d-flex align-items-center gap-2"
                            id="btnAddBranch">
                        <i class="fas fa-plus"></i>
                        <span>Add Branch</span>
                    </button>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover table-striped">

                            <thead>
                            <tr>
                                <th width="80">#</th>
                                <th>Branch Name</th>
                                <th>Address</th>
                                <th width="170">Action</th>
                            </tr>
                            </thead>

                            <tbody id="branchTableBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    Loading branches...
                                </td>
                            </tr>
                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </section>
    </div>

    <!-- Branch Modal -->

    <div class="modal fade" id="branchModal" tabindex="-1">

        <div class="modal-dialog">

            <form id="branchForm">

                @csrf

                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">
                            <span id="modalTitle">Add Branch</span>
                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="branch_id">

                        <div class="mb-3">

                            <label class="form-label">
                                Branch Name
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                   class="form-control"
                                   id="branch_name"
                                   name="branch_name">

                            <small class="text-danger error branch_name_error"></small>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Address
                            </label>

                            <textarea class="form-control"
                                      id="address"
                                      name="address"
                                      rows="3"></textarea>

                            <small class="text-danger error address_error"></small>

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
                            Save Branch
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

        function loadBranches() {

            $.ajax({

                url: "{{ route('branches.data') }}",
                type: "GET",

                success: function (response) {

                    let rows = '';

                    if(response.branches.length === 0){

                        rows = `
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                No branches found.
                            </td>
                        </tr>
                    `;

                    }else{

                        $.each(response.branches,function(index,branch){

                            rows += `
                            <tr>

                                <td>${index+1}</td>

                                <td>${branch.branch_name}</td>

                                <td>${branch.address ?? '-'}</td>

                                <td>

                                    <button class="btn btn-sm btn-warning btnEdit"
                                            data-id="${branch.id}"
                                            data-name="${branch.branch_name}"
                                            data-address="${branch.address ?? ''}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <button class="btn btn-sm btn-danger btnDelete"
                                            data-id="${branch.id}">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </td>

                            </tr>
                        `;

                        });

                    }

                    $('#branchTableBody').html(rows);

                },

                error:function(){

                    Swal.fire({
                        icon:'error',
                        title:'Error',
                        text:'Failed to load branches.'
                    });

                }

            });

        }

        loadBranches();

        $.ajaxSetup({
            headers:{
                'X-CSRF-TOKEN':$('meta[name="csrf-token"]').attr('content')
            }
        });

        let branchModal = new bootstrap.Modal(document.getElementById('branchModal'));

        function clearErrors(){

            $('.error').text('');

        }

        function resetForm(){

            $('#branchForm')[0].reset();
            $('#branch_id').val('');
            clearErrors();

        }

        function toast(icon,message){

            Swal.fire({
                toast:true,
                position:'top-end',
                icon:icon,
                title:message,
                timer:2500,
                showConfirmButton: false,
                showCloseButton: true
            });

        }

        $('#btnAddBranch').click(function(){

            resetForm();

            $('#modalTitle').text('Add Branch');
            $('#saveBtn').text('Save Branch');

            branchModal.show();

        });

        $('#branchForm').submit(function(e){

            e.preventDefault();

            clearErrors();

            let id = $('#branch_id').val();

            let url = id
                ? "{{ route('branches.update',':id') }}".replace(':id',id)
                : "{{ route('branches.store') }}";

            let method = id ? 'PUT' : 'POST';

            $('#saveBtn').prop('disabled',true).text('Saving...');

            Swal.fire({
                    title:'Saving...',
                    allowOutsideClick:false,
                    didOpen:()=>Swal.showLoading()
        });

            $.ajax({

                url:url,
                type:method,
                data:$(this).serialize(),

                success:function(response){

                    Swal.close();

                    branchModal.hide();

                    toast('success',response.message);

                    loadBranches();

                },

                error:function(xhr){

                    Swal.close();

                    if(xhr.status==422){

                        $.each(xhr.responseJSON.errors,function(key,value){

                            $('.'+key+'_error').text(value[0]);

                        });

                    }else{

                        Swal.fire({
                            icon:'error',
                            title:'Error',
                            text:'Something went wrong.'
                        });

                    }

                },

                complete:function(){

                    $('#saveBtn').prop('disabled',false)
                        .text(id ? 'Update Branch' : 'Save Branch');

                }

            });

        });

        $(document).on('click','.btnEdit',function(){

            resetForm();

            $('#branch_id').val($(this).data('id'));
            $('#branch_name').val($(this).data('name'));
            $('#address').val($(this).data('address'));

            $('#modalTitle').text('Edit Branch');
            $('#saveBtn').text('Update Branch');

            branchModal.show();

        });

        $(document).on('click','.btnDelete',function(){

            let id=$(this).data('id');

            Swal.fire({
                title: 'Delete Branch?',
                text: 'Once deleted, you cannot recover this branch!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel'
            }).then((result)=>{

                if(result.isConfirmed){

                $.ajax({

                    url:"{{ route('branches.delete',':id') }}".replace(':id',id),

                    type:'POST',

                    data:{
                        _token:$('meta[name="csrf-token"]').attr('content')
                    },

                    success:function(response){

                        toast('success',response.message);

                        loadBranches();

                    },

                    error:function(xhr){

                        let message='Unable to delete branch.';

                        if(xhr.responseJSON){
                            message=xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon:'error',
                            title:'Delete Failed',
                            text:message
                        });

                    }

                });

            }

        });

        });

    });

</script>

@endpush