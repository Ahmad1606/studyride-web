<div class="user-card">

    {{-- ==========================================================
         HEADER
    =========================================================== --}}

    <div class="user-card-header">

        <div>
            <h4>Bus Driver Accounts</h4>
            <p>Create bus driver accounts and manage their account access.</p>
        </div>

        <button type="button"
                class="btn-create-driver"
                data-bs-toggle="modal"
                data-bs-target="#createDriverModal">
            <i class="bi bi-plus-lg"></i>
            Create Bus Driver Account
        </button>

    </div>


    {{-- ==========================================================
         SEARCH & FILTERS
    =========================================================== --}}

    <div class="toolbar">

        <form action="{{ route('users.index') }}" method="GET" class="row g-2 align-items-end">

            <input type="hidden" name="role" value="bus_driver">

            <div class="col-lg-6 col-md-12">
                <label class="form-label">Search</label>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Name, email or contact"
                           autocomplete="off">
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <label class="form-label">Account Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="Active" {{ $status === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ $status === 'Inactive' ? 'selected' : '' }}>Deactivated</option>
                </select>
            </div>

            <div class="col-lg-3 col-md-6 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel me-1"></i>
                    Apply
                </button>

                @if($search !== '' || $status)
                    <a href="{{ route('users.index', ['role' => 'bus_driver']) }}" class="btn-reset" title="Clear search and filters">
                        <i class="bi bi-x-lg me-1"></i>
                        Clear
                    </a>
                @endif
            </div>

        </form>

    </div>


    {{-- ==========================================================
         BUS DRIVER TABLE
    =========================================================== --}}

    <div class="table-responsive">

        <table class="table user-table">

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Verification</th>
                    <th>Account Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>

            <tbody>

                @forelse($users as $user)

                    @php
                        $isActive = $user->AccountStatus !== 'Inactive';
                    @endphp

                    <tr class="{{ $isActive ? '' : 'row-inactive' }}">

                        {{-- Name --}}
                        <td>
                            <span class="user-name">{{ $user->UserName }}</span>
                        </td>


                        {{-- Contact --}}
                        <td>
                            @if($user->UserContact)
                                {{ $user->UserContact }}
                            @else
                                <span class="not-available">-</span>
                            @endif
                        </td>


                        {{-- Verification --}}
                        <td>
                            @if($user->IsVerify)
                                <span class="status-badge verified">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Verified
                                </span>
                            @else
                                <span class="status-badge pending">
                                    <i class="bi bi-hourglass-split"></i>
                                    Pending
                                </span>
                            @endif
                        </td>


                        {{-- Account Status --}}
                        <td>
                            @if($isActive)
                                <span class="status-badge active">
                                    <span class="status-dot"></span>
                                    Active
                                </span>
                            @else
                                <span class="status-badge inactive">
                                    <span class="status-dot"></span>
                                    Deactivated
                                </span>
                            @endif
                        </td>


                        {{-- Action --}}
                        <td>
                            <div class="action-buttons">

                                <a href="{{ route('users.show', $user->UserID) }}"
                                   class="btn-act view"
                                   title="View driver details">
                                    <i class="bi bi-eye"></i>
                                    View
                                </a>

                                @if($isActive)
                                    <form action="{{ route('users.deactivate', $user->UserID) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn-act deactivate"
                                                title="Block this driver from using the mobile app"
                                                onclick="return confirm('Deactivate {{ addslashes($user->UserName) }}?\n\nThe driver will be logged out and cannot use the StudyRide app until reactivated.')">
                                            <i class="bi bi-slash-circle"></i>
                                            Deactivate
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('users.activate', $user->UserID) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn-act activate"
                                                title="Allow this driver to use the mobile app again"
                                                onclick="return confirm('Activate {{ addslashes($user->UserName) }}?')">
                                            <i class="bi bi-check-circle"></i>
                                            Activate
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="empty-state">

                            <i class="bi bi-person-badge"></i>

                            <h6>No bus drivers found</h6>

                            @if($search !== '' || $status)
                                <p>No bus drivers match your search or filters.</p>
                                <a href="{{ route('users.index', ['role' => 'bus_driver']) }}" class="btn btn-sm btn-outline-secondary">
                                    Clear search and filters
                                </a>
                            @else
                                <p>Use <strong>Create Bus Driver Account</strong> to add the first driver.</p>
                            @endif

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- ==========================================================
         FOOTER: PAGINATION + NOTE
    =========================================================== --}}

    @if($users->total() > 0)

        <div class="pagination-wrapper">

            <div class="pagination-info">
                Showing <strong>{{ $users->firstItem() }}</strong>
                to <strong>{{ $users->lastItem() }}</strong>
                of <strong>{{ $users->total() }}</strong> bus drivers
                <span class="ms-2">&middot;</span>
                <span class="ms-2">
                    To edit, delete or assign schedules, go to
                    <a href="{{ route('drivers.index') }}" class="driver-module-link">Manage Bus Driver</a>.
                </span>
            </div>

            @if($users->hasPages())
                {{ $users->links('pagination::bootstrap-5') }}
            @endif

        </div>

    @endif

</div>


{{-- ==========================================================
     CREATE BUS DRIVER MODAL
=========================================================== --}}

<div class="modal fade"
     id="createDriverModal"
     tabindex="-1"
     aria-labelledby="createDriverModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content driver-modal">

            {{-- Header --}}

            <div class="modal-header driver-modal-header">

                <div class="modal-title-wrapper">

                    <div class="modal-icon">
                        <i class="bi bi-person-plus"></i>
                    </div>

                    <div>
                        <h5 class="modal-title" id="createDriverModalLabel">
                            Create Bus Driver Account
                        </h5>
                        <p>The driver will use this email and password to log in to the mobile app.</p>
                    </div>

                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>


            {{-- Form --}}

            <form action="{{ route('users.drivers.store') }}" method="POST">

                @csrf

                <div class="modal-body driver-modal-body">

                    {{-- Personal Information --}}

                    <div class="modal-section">

                        <div class="modal-section-title">
                            <i class="bi bi-person"></i>
                            Personal Information
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label for="driverName" class="form-label">
                                    Full Name <span>*</span>
                                </label>
                                <input type="text"
                                       id="driverName"
                                       name="UserName"
                                       value="{{ old('UserName') }}"
                                       class="form-control @error('UserName') is-invalid @enderror"
                                       placeholder="Driver's full name"
                                       required>
                                @error('UserName')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="driverContact" class="form-label">
                                    Contact Number <span>*</span>
                                </label>
                                <input type="text"
                                       id="driverContact"
                                       name="UserContact"
                                       value="{{ old('UserContact') }}"
                                       class="form-control @error('UserContact') is-invalid @enderror"
                                       placeholder="e.g. 012-3456789"
                                       required>
                                @error('UserContact')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                    </div>


                    {{-- Login Information --}}

                    <div class="modal-section">

                        <div class="modal-section-title">
                            <i class="bi bi-person-vcard"></i>
                            Login Information
                        </div>

                        <div class="mb-3">
                            <label for="driverEmail" class="form-label">
                                Email Address <span>*</span>
                            </label>
                            <input type="email"
                                   id="driverEmail"
                                   name="UserEmail"
                                   value="{{ old('UserEmail') }}"
                                   class="form-control @error('UserEmail') is-invalid @enderror"
                                   placeholder="Driver's email address"
                                   required>
                            @error('UserEmail')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label for="driverPassword" class="form-label">
                                    Password <span>*</span>
                                </label>
                                <div class="password-wrapper">
                                    <input type="password"
                                           id="driverPassword"
                                           name="Password"
                                           class="form-control @error('Password') is-invalid @enderror"
                                           placeholder="Minimum 8 characters"
                                           required>
                                    <button type="button"
                                            class="password-toggle"
                                            onclick="toggleDriverPassword('driverPassword', this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('Password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="driverPasswordConfirmation" class="form-label">
                                    Confirm Password <span>*</span>
                                </label>
                                <div class="password-wrapper">
                                    <input type="password"
                                           id="driverPasswordConfirmation"
                                           name="Password_confirmation"
                                           class="form-control"
                                           placeholder="Re-enter password"
                                           required>
                                    <button type="button"
                                            class="password-toggle"
                                            onclick="toggleDriverPassword('driverPasswordConfirmation', this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                        </div>

                    </div>


                    {{-- Info --}}

                    <div class="driver-info-box">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            <strong>Good to know</strong>
                            <p>
                                The account is created as a <strong>Bus Driver</strong>, verified
                                and active straight away. Assign schedules afterwards in
                                <strong>Manage Bus Driver</strong>.
                            </p>
                        </div>
                    </div>

                </div>


                {{-- Footer --}}

                <div class="modal-footer driver-modal-footer">

                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn-modal-create">
                        <i class="bi bi-person-plus"></i>
                        Create Account
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- ==========================================================
     STYLES
=========================================================== --}}

@push('styles')

<style>

    .driver-module-link {
        color: #08A3B5;
        font-weight: 600;
        text-decoration: none;
    }

    .driver-module-link:hover {
        text-decoration: underline;
    }


    /* Create button */

    .btn-create-driver {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 40px;
        padding: 0 18px;
        background: #08BBD0;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .btn-create-driver:hover {
        background: #2C7C96;
        color: #ffffff;
    }


    /* Modal */

    .driver-modal {
        border: none;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 15px 50px rgba(23, 37, 58, 0.18);
    }

    .driver-modal-header {
        padding: 20px 24px;
        border-bottom: 1px solid #edf0f3;
    }

    .modal-title-wrapper {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .modal-icon {
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(8, 187, 208, 0.10);
        color: #08BBD0;
        font-size: 20px;
    }

    .driver-modal-header .modal-title {
        margin: 0;
        color: #17253A;
        font-size: 17px;
        font-weight: 700;
    }

    .driver-modal-header p {
        margin: 3px 0 0;
        color: #8994A5;
        font-size: 12px;
    }

    .driver-modal-body {
        padding: 24px;
    }

    .modal-section {
        margin-bottom: 20px;
    }

    .modal-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 14px;
        padding-bottom: 9px;
        border-bottom: 1px solid #edf0f3;
        color: #17253A;
        font-size: 13px;
        font-weight: 700;
    }

    .modal-section-title i {
        color: #08BBD0;
        font-size: 15px;
    }

    .driver-modal .form-label {
        display: block;
        margin-bottom: 6px;
        color: #4B5A70;
        font-size: 12px;
        font-weight: 600;
    }

    .driver-modal .form-label span {
        color: #dc3545;
    }

    .driver-modal .form-control {
        height: 42px;
        border: 1px solid #dfe5eb;
        border-radius: 8px;
        padding: 0 12px;
        color: #4B5A70;
        font-size: 13px;
        box-shadow: none;
    }

    .driver-modal .form-control:focus {
        border-color: #08BBD0;
        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.08);
    }

    .driver-modal .form-control::placeholder {
        color: #adb6c2;
    }

    .password-wrapper {
        position: relative;
    }

    .password-wrapper .form-control {
        padding-right: 42px;
    }

    .password-toggle {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #8994A5;
    }

    .password-toggle:hover {
        color: #08BBD0;
    }

    .driver-info-box {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px;
        border-radius: 8px;
        background: rgba(8, 187, 208, 0.06);
        border: 1px solid rgba(8, 187, 208, 0.15);
    }

    .driver-info-box > i {
        color: #08BBD0;
        font-size: 17px;
    }

    .driver-info-box strong {
        color: #2C7C96;
        font-size: 12px;
    }

    .driver-info-box p {
        margin: 3px 0 0;
        color: #6f7c8d;
        font-size: 12px;
        line-height: 1.5;
    }

    .driver-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        padding: 15px 24px;
        background: #fafbfc;
        border-top: 1px solid #edf0f3;
    }

    .btn-modal-cancel {
        height: 40px;
        padding: 0 18px;
        border: 1px solid #dfe5eb;
        border-radius: 8px;
        background: #ffffff;
        color: #4B5A70;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-modal-cancel:hover {
        background: #f5f7f9;
    }

    .btn-modal-create {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 40px;
        padding: 0 18px;
        border: none;
        border-radius: 8px;
        background: #08BBD0;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-modal-create:hover {
        background: #2C7C96;
    }

    @media (max-width: 768px) {

        .btn-create-driver {
            width: 100%;
        }

        .driver-modal-footer {
            flex-direction: column-reverse;
        }

        .btn-modal-cancel,
        .btn-modal-create {
            width: 100%;
            justify-content: center;
        }

    }

</style>

@endpush


{{-- ==========================================================
     JAVASCRIPT
=========================================================== --}}

@push('scripts')

<script>

    function toggleDriverPassword(inputId, button)
    {
        const input = document.getElementById(inputId);
        const icon = button.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    }

    // Re-open the Create Driver modal if the form came back with validation errors
    @if($errors->hasAny(['UserName', 'UserContact', 'UserEmail', 'Password']))
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('createDriverModal')).show();
        });
    @endif

</script>

@endpush