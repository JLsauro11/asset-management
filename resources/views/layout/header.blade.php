<header class="mb-3">
    <div class="d-flex align-items-center justify-content-between">
        <a href="#" class="burger-btn d-block d-xl-none">
            <i class="bi bi-justify fs-3"></i>
        </a>

        <div class="dropdown ms-auto">
            <button class="btn bg-white border rounded-pill d-flex align-items-center gap-2 px-3 py-2 shadow-sm"
                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span id="accountInitial"
                      class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
                      style="width: 34px; height: 34px; background: #ed1c24;">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>

                <span class="text-start d-none d-sm-block">
                    <span id="accountHeaderName"
                          class="d-block fw-bold text-dark"
                          style="line-height: 1.1;">
                        {{ auth()->user()->name }}
                    </span>
                    <small class="text-muted">Administrator</small>
                </span>

                <i class="bi bi-chevron-down text-muted ms-1"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end border-0 shadow mt-2 account-dropdown-menu">
                <li class="px-3 py-2">
                    <div id="accountDropdownName" class="fw-bold">
                        {{ auth()->user()->name }}
                    </div>
                    <small id="accountDropdownEmail" class="text-muted">
                        {{ auth()->user()->email }}
                    </small>
                </li>

                <li><hr class="dropdown-divider"></li>

                <li>
                    <button type="button"
                            class="dropdown-item"
                            data-bs-toggle="modal"
                            data-bs-target="#accountSettingsModal">
                        <i class="bi bi-gear me-2"></i>Account Settings
                    </button>
                </li>

                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<div class="modal fade"
     id="accountSettingsModal"
     tabindex="-1"
     aria-labelledby="accountSettingsModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header account-modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-1" id="accountSettingsModalLabel">
                        <i class="bi bi-gear-fill me-2"></i>Account Settings
                    </h5>
                    <small class="text-white-50">
                        Manage your account information and password.
                    </small>
                </div>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body p-0">
                <ul class="nav nav-tabs account-settings-tabs px-4 pt-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active"
                                id="profile-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#profile-pane"
                                type="button"
                                role="tab">
                            <i class="bi bi-person me-2"></i>Information
                        </button>
                    </li>

                    <li class="nav-item" role="presentation">
                        <button class="nav-link"
                                id="password-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#password-pane"
                                type="button"
                                role="tab">
                            <i class="bi bi-shield-lock me-2"></i>Change Password
                        </button>
                    </li>
                </ul>

                <div class="tab-content p-4">
                    <div class="tab-pane fade show active"
                         id="profile-pane"
                         role="tabpanel"
                         tabindex="0">

                        <form id="accountProfileForm"
                              method="POST"
                              action="{{ route('account.profile.update') }}"
                              novalidate>
                            @csrf
                            @method('PUT')

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="account_name" class="form-label fw-semibold">
                                        Full Name
                                    </label>

                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="bi bi-person"></i>
                                        </span>

                                        <input type="text"
                                               class="form-control"
                                               id="account_name"
                                               name="name"
                                               value="{{ auth()->user()->name }}">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="account_email" class="form-label fw-semibold">
                                        Email Address
                                    </label>

                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="bi bi-envelope"></i>
                                        </span>

                                        <input type="email"
                                               class="form-control"
                                               id="account_email"
                                               name="email"
                                               value="{{ auth()->user()->email }}">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button"
                                        class="btn btn-light px-4"
                                        data-bs-dismiss="modal">
                                    Cancel
                                </button>

                                <button type="submit"
                                        id="saveProfileBtn"
                                        class="btn btn-primary px-4">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <span>Save Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade"
                         id="password-pane"
                         role="tabpanel"
                         tabindex="0">

                        <form id="accountPasswordForm"
                              method="POST"
                              action="{{ route('account.password.update') }}"
                              novalidate>
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="current_password" class="form-label fw-semibold">
                                    Current Password
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="bi bi-lock"></i>
                                    </span>

                                    <input type="password"
                                           class="form-control"
                                           id="current_password"
                                           name="current_password"
                                           autocomplete="current-password">

                                    <button class="btn btn-outline-secondary password-toggle"
                                            type="button"
                                            data-target="current_password"
                                            aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="new_password" class="form-label fw-semibold">
                                        New Password
                                    </label>

                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="bi bi-key"></i>
                                        </span>

                                        <input type="password"
                                               class="form-control"
                                               id="new_password"
                                               name="password"
                                               autocomplete="new-password">

                                        <button class="btn btn-outline-secondary password-toggle"
                                                type="button"
                                                data-target="new_password"
                                                aria-label="Show password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label fw-semibold">
                                        Confirm New Password
                                    </label>

                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="bi bi-key-fill"></i>
                                        </span>

                                        <input type="password"
                                               class="form-control"
                                               id="password_confirmation"
                                               name="password_confirmation"
                                               autocomplete="new-password">

                                        <button class="btn btn-outline-secondary password-toggle"
                                                type="button"
                                                data-target="password_confirmation"
                                                aria-label="Show password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-text mt-3">
                                Password must have at least 8 characters, including uppercase,
                                lowercase, and a number.
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button"
                                        class="btn btn-light px-4"
                                        data-bs-dismiss="modal">
                                    Cancel
                                </button>

                                <button type="submit"
                                        id="changePasswordBtn"
                                        class="btn btn-primary px-4">
                                    <i class="bi bi-shield-check me-2"></i>
                                    <span>Change Password</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('css')
<style>
    .account-dropdown-menu {
        min-width: 240px;
    }

    .account-modal-header {
        color: #fff;
        background: linear-gradient(135deg, #ed1c24, #a8070e);
        border-bottom: 0;
        padding: 1.25rem 1.5rem;
    }

    .account-settings-tabs {
        border-bottom: 1px solid #e9ecef;
    }

    .account-settings-tabs .nav-link {
        color: #6c757d;
        font-weight: 700;
        border: 0;
        border-bottom: 3px solid transparent;
        padding: .85rem 1rem;
    }

    .account-settings-tabs .nav-link.active {
        color: #ed1c24;
        background: transparent;
        border-bottom-color: #ed1c24;
    }

    #accountSettingsModal .form-control,
    #accountSettingsModal .input-group-text,
    #accountSettingsModal .password-toggle {
        min-height: 44px;
    }
</style>
@endpush

@push('scripts')
<script>
    $(function () {
        const savedProfile = {
            name: @json(auth()->user()->name),
            email: @json(auth()->user()->email)
        };

        const AccountToast = Swal.mixin({
            toast: true,
            position: 'top-end',

            showConfirmButton: false,
            showCloseButton: true, // <-- X button

            timer: 4500,
            timerProgressBar: true,

//            didOpen: function (toast) {
//                toast.addEventListener('mouseenter', Swal.stopTimer);
//                toast.addEventListener('mouseleave', Swal.resumeTimer);
//            }
        });

        function toast(icon, message) {
            AccountToast.fire({
                icon: icon,
                title: message
            });
        }

        function showValidationToasts(xhr) {

            let message = 'Something went wrong. Please try again.';

            if (xhr.status === 422 && xhr.responseJSON) {

                // Unahin ang message na galing mismo sa controller
                if (xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }

                // Fallback kung walang message
                else if (xhr.responseJSON.errors) {

                    const firstKey = Object.keys(xhr.responseJSON.errors)[0];

                    if (firstKey) {
                        message = xhr.responseJSON.errors[firstKey][0];
                    }
                }
            }
            else if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }

            toast('error', message);
        }

        function hideAccountModal() {
            const modalElement = document.getElementById('accountSettingsModal');

            if (
                window.bootstrap &&
                bootstrap.Modal &&
                typeof bootstrap.Modal.getInstance === 'function'
            ) {
                const instance = bootstrap.Modal.getInstance(modalElement);

                if (instance) {
                    instance.hide();
                    return;
                }
            }

            if ($.fn.modal) {
                $('#accountSettingsModal').modal('hide');
                return;
            }

            $('[data-bs-dismiss="modal"]').first().trigger('click');
        }

        function resetPasswordFields() {
            $('#accountPasswordForm')[0].reset();

            $('#accountPasswordForm input[type="text"]').attr('type', 'password');

            $('#accountPasswordForm .password-toggle')
                .attr('aria-label', 'Show password')
                .find('i')
                .removeClass('bi-eye-slash')
                .addClass('bi-eye');
        }

        $('.password-toggle').on('click', function () {
            const input = $('#' + $(this).data('target'));
            const icon = $(this).find('i');
            const willShow = input.attr('type') === 'password';

            input.attr('type', willShow ? 'text' : 'password');

            icon.toggleClass('bi-eye', !willShow);
            icon.toggleClass('bi-eye-slash', willShow);

            $(this).attr(
                'aria-label',
                willShow ? 'Hide password' : 'Show password'
            );
        });

        $('#accountProfileForm').on('submit', function (event) {
            event.preventDefault();

            const form = $(this);
            const button = $('#saveProfileBtn');
            const originalHtml = button.html();

            button
                .prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-2"></span>Saving...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json'
                }
            })
                .done(function (response) {
                    savedProfile.name = response.user.name;
                    savedProfile.email = response.user.email;

                    $('#account_name').val(response.user.name);
                    $('#account_email').val(response.user.email);

                    $('#accountHeaderName').text(response.user.name);
                    $('#accountDropdownName').text(response.user.name);
                    $('#accountDropdownEmail').text(response.user.email);
                    $('#accountInitial').text(response.user.initial);

                    toast('success', response.message);
                    hideAccountModal();
                })
                .fail(showValidationToasts)
                .always(function () {
                    button.prop('disabled', false).html(originalHtml);
                });
        });

        $('#accountPasswordForm').on('submit', function (event) {
            event.preventDefault();

            const form = $(this);
            const button = $('#changePasswordBtn');
            const originalHtml = button.html();

            button
                .prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-2"></span>Saving...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'Accept': 'application/json'
                }
            })
                .done(function (response) {
                    resetPasswordFields();
                    toast('success', response.message);
                    hideAccountModal();
                })
                .fail(showValidationToasts)
                .always(function () {
                    button.prop('disabled', false).html(originalHtml);
                });
        });

        $('#accountSettingsModal').on('hidden.bs.modal', function () {
            $('#account_name').val(savedProfile.name);
            $('#account_email').val(savedProfile.email);
            resetPasswordFields();

            $('#profile-tab').trigger('click');
        });
    });
</script>
@endpush