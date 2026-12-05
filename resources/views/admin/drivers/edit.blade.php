@extends('layouts.admin')

@section('title', 'Edit Bus Driver')
@section('page-title', 'Manage Bus Driver')

@section('content')

<div class="edit-driver-page">


{{-- ==============================
     HEADER
============================== --}}
<div class="page-header">

    <div>
        <h4>Edit Bus Driver</h4>

        <p>
            Update the bus driver account information.
        </p>
    </div>

    <a href="{{ route('drivers.index') }}" class="btn btn-back">
        <i class="bi bi-arrow-left me-2"></i>
        Back to Drivers
    </a>

</div>


{{-- ==============================
     VALIDATION ERRORS
============================== --}}
@if($errors->any())

    <div class="alert alert-danger custom-alert">

        <div class="alert-title">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            Please correct the following errors:
        </div>

        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif


{{-- ==============================
     EDIT CARD
============================== --}}
<div class="edit-driver-card">

    <div class="card-header-custom">

        <div class="header-icon">
            <i class="bi bi-person-badge-fill"></i>
        </div>

        <div>
            <h5>Driver Account Information</h5>

            <p>
                Update the account details for
                <strong>{{ $driver->UserName }}</strong>.
            </p>
        </div>

    </div>


    <form action="{{ route('drivers.update', $driver->UserID) }}"
          method="POST">

        @csrf
        @method('PUT')


        <div class="form-body">

            {{-- ==============================
                 DRIVER NAME
            ============================== --}}
            <div class="form-group">

                <label for="UserName">
                    Driver Name
                    <span>*</span>
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-person"></i>

                    <input type="text"
                           id="UserName"
                           name="UserName"
                           value="{{ old('UserName', $driver->UserName) }}"
                           class="form-control @error('UserName') is-invalid @enderror"
                           placeholder="Enter driver name"
                           required>

                </div>

                @error('UserName')
                    <div class="field-error">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- ==============================
                 EMAIL
            ============================== --}}
            <div class="form-group">

                <label for="UserEmail">
                    Email Address
                    <span>*</span>
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-envelope"></i>

                    <input type="email"
                           id="UserEmail"
                           name="UserEmail"
                           value="{{ old('UserEmail', $driver->UserEmail) }}"
                           class="form-control @error('UserEmail') is-invalid @enderror"
                           placeholder="Enter email address"
                           required>

                </div>

                @error('UserEmail')
                    <div class="field-error">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- ==============================
                 CONTACT
            ============================== --}}
            <div class="form-group">

                <label for="UserContact">
                    Contact Number
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-telephone"></i>

                    <input type="text"
                           id="UserContact"
                           name="UserContact"
                           value="{{ old('UserContact', $driver->UserContact) }}"
                           class="form-control @error('UserContact') is-invalid @enderror"
                           placeholder="Enter contact number">

                </div>

                @error('UserContact')
                    <div class="field-error">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- ==============================
                 VERIFICATION
            ============================== --}}
            <div class="form-group">

                <label for="IsVerify">
                    Account Verification
                    <span>*</span>
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-shield-check"></i>

                    <select id="IsVerify"
                            name="IsVerify"
                            class="form-select @error('IsVerify') is-invalid @enderror"
                            required>

                        <option value="1"
                            {{ old('IsVerify', $driver->IsVerify) == 1 ? 'selected' : '' }}>
                            Verified
                        </option>

                        <option value="0"
                            {{ old('IsVerify', $driver->IsVerify) == 0 ? 'selected' : '' }}>
                            Not Verified
                        </option>

                    </select>

                </div>

                <div class="field-help">
                    <i class="bi bi-info-circle me-1"></i>
                    Only verified drivers should be assigned to operate university buses.
                </div>

                @error('IsVerify')
                    <div class="field-error">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- ==============================
                 PASSWORD SECTION
            ============================== --}}
            <div class="password-section">

                <div class="password-section-header">

                    <div>
                        <h6>
                            <i class="bi bi-lock-fill me-2"></i>
                            Change Password
                        </h6>

                        <p>
                            Leave the password fields empty if you do not want to change the password.
                        </p>
                    </div>

                </div>


                <div class="password-grid">

                    {{-- PASSWORD --}}
                    <div class="form-group">

                        <label for="Password">
                            New Password
                        </label>

                        <div class="password-wrapper">

                            <i class="bi bi-key"></i>

                            <input type="password"
                                   id="Password"
                                   name="Password"
                                   class="form-control @error('Password') is-invalid @enderror"
                                   placeholder="Enter new password">

                            <button type="button"
                                    class="password-toggle"
                                    onclick="togglePassword('Password', this)">

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

                        @error('Password')
                            <div class="field-error">
                                {{ $message }}
                            </div>
                        @enderror

                        <div class="field-help">
                            Minimum 8 characters.
                        </div>

                    </div>


                    {{-- CONFIRM PASSWORD --}}
                    <div class="form-group">

                        <label for="Password_confirmation">
                            Confirm New Password
                        </label>

                        <div class="password-wrapper">

                            <i class="bi bi-key-fill"></i>

                            <input type="password"
                                   id="Password_confirmation"
                                   name="Password_confirmation"
                                   class="form-control"
                                   placeholder="Confirm new password">

                            <button type="button"
                                    class="password-toggle"
                                    onclick="togglePassword('Password_confirmation', this)">

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

                    </div>

                </div>

            </div>


            {{-- ==============================
                 ACCOUNT INFORMATION
            ============================== --}}
            <div class="account-info">

                <div class="info-item">

                    <span class="info-label">
                        User ID
                    </span>

                    <span class="info-value">
                        {{ $driver->UserID }}
                    </span>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Account Role
                    </span>

                    <span class="role-badge">
                        <i class="bi bi-person-badge-fill me-1"></i>
                        Bus Driver
                    </span>

                </div>

            </div>

        </div>


        {{-- ==============================
             FORM FOOTER
        ============================== --}}
        <div class="form-footer">

            <a href="{{ route('drivers.index') }}"
               class="btn btn-cancel">

                Cancel

            </a>

            <button type="submit"
                    class="btn btn-update">

                <i class="bi bi-check-lg me-2"></i>
                Update Driver

            </button>

        </div>

    </form>

</div>


</div>

<style>

    /* =========================================
       PAGE
    ========================================= */

    .edit-driver-page {
        max-width: 900px;
        margin: 0 auto;
    }


    /* =========================================
       HEADER
    ========================================= */

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        gap: 15px;
    }

    .page-header h4 {
        margin: 0;
        color: #17253A;
        font-size: 20px;
        font-weight: 700;
    }

    .page-header p {
        margin: 5px 0 0;
        color: #8994A5;
        font-size: 13px;
    }

    .btn-back {
        background: #ffffff;
        color: #4B5A70;
        border: 1px solid #dfe5ec;
        border-radius: 9px;
        padding: 9px 15px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }

    .btn-back:hover {
        background: #f5f7f9;
        color: #17253A;
        border-color: #cdd5de;
    }


    /* =========================================
       ALERT
    ========================================= */

    .custom-alert {
        border: none;
        border-radius: 10px;
        font-size: 12px;
        margin-bottom: 18px;
    }

    .alert-title {
        font-weight: 700;
        margin-bottom: 5px;
    }

    .custom-alert ul {
        margin: 5px 0 0 22px;
        padding: 0;
    }


    /* =========================================
       CARD
    ========================================= */

    .edit-driver-card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(23, 37, 58, 0.06);
        overflow: hidden;
    }


    /* =========================================
       CARD HEADER
    ========================================= */

    .card-header-custom {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 21px 25px;
        border-bottom: 1px solid #edf0f4;
    }

    .header-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: #e7f9fc;
        color: #08BBD0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .card-header-custom h5 {
        margin: 0;
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
    }

    .card-header-custom p {
        margin: 4px 0 0;
        color: #8994A5;
        font-size: 11px;
    }


    /* =========================================
       FORM BODY
    ========================================= */

    .form-body {
        padding: 25px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group > label {
        display: block;
        color: #17253A;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .form-group > label span {
        color: #dc3545;
    }

    .input-wrapper,
    .password-wrapper {
        position: relative;
    }

    .input-wrapper > i,
    .password-wrapper > i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #8994A5;
        z-index: 2;
        font-size: 13px;
    }

    .input-wrapper .form-control,
    .input-wrapper .form-select {
        height: 42px;
        border: 1px solid #dfe5ec;
        border-radius: 9px;
        padding-left: 38px;
        font-size: 12px;
        color: #4B5A70;
        box-shadow: none;
    }

    .input-wrapper .form-control:focus,
    .input-wrapper .form-select:focus {
        border-color: #08BBD0;
        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.08);
    }

    .input-wrapper .form-control.is-invalid,
    .input-wrapper .form-select.is-invalid {
        border-color: #dc3545;
    }


    /* =========================================
       FIELD HELP / ERROR
    ========================================= */

    .field-help {
        margin-top: 6px;
        color: #8994A5;
        font-size: 10px;
    }

    .field-error {
        margin-top: 5px;
        color: #dc3545;
        font-size: 10px;
    }


    /* =========================================
       PASSWORD
    ========================================= */

    .password-section {
        background: #f8fafb;
        border: 1px solid #edf0f4;
        border-radius: 11px;
        padding: 17px;
        margin-top: 5px;
    }

    .password-section-header {
        margin-bottom: 17px;
    }

    .password-section-header h6 {
        margin: 0;
        color: #17253A;
        font-size: 13px;
        font-weight: 700;
    }

    .password-section-header h6 i {
        color: #08BBD0;
    }

    .password-section-header p {
        margin: 4px 0 0;
        color: #8994A5;
        font-size: 10px;
    }

    .password-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .password-grid .form-group {
        margin-bottom: 0;
    }

    .password-wrapper .form-control {
        height: 42px;
        border: 1px solid #dfe5ec;
        border-radius: 9px;
        padding-left: 38px;
        padding-right: 40px;
        font-size: 12px;
        box-shadow: none;
    }

    .password-wrapper .form-control:focus {
        border-color: #08BBD0;
        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.08);
    }

    .password-toggle {
        position: absolute;
        right: 9px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #8994A5;
        padding: 5px;
        cursor: pointer;
        z-index: 2;
    }

    .password-toggle:hover {
        color: #08BBD0;
    }


    /* =========================================
       ACCOUNT INFO
    ========================================= */

    .account-info {
        display: flex;
        gap: 12px;
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid #edf0f4;
    }

    .info-item {
        flex: 1;
        background: #f8fafb;
        border: 1px solid #edf0f4;
        border-radius: 9px;
        padding: 11px 13px;
    }

    .info-label {
        display: block;
        color: #8994A5;
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 4px;
    }

    .info-value {
        color: #17253A;
        font-size: 12px;
        font-weight: 600;
    }

    .role-badge {
        display: inline-flex;
        align-items: center;
        color: #2C7C96;
        background: #eef8fa;
        border-radius: 15px;
        padding: 4px 8px;
        font-size: 10px;
        font-weight: 600;
    }


    /* =========================================
       FORM FOOTER
    ========================================= */

    .form-footer {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 15px 25px;
        border-top: 1px solid #edf0f4;
        background: #fcfdfe;
    }

    .btn-cancel {
        background: #f1f3f5;
        color: #4B5A70;
        border: none;
        border-radius: 8px;
        padding: 9px 17px;
        font-size: 11px;
        font-weight: 600;
    }

    .btn-cancel:hover {
        background: #e2e6ea;
        color: #17253A;
    }

    .btn-update {
        background: #08BBD0;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 9px 17px;
        font-size: 11px;
        font-weight: 600;
    }

    .btn-update:hover {
        background: #2C7C96;
        color: #ffffff;
    }


    /* =========================================
       RESPONSIVE
    ========================================= */

    @media (max-width: 768px) {

        .page-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .password-grid {
            grid-template-columns: 1fr;
        }

        .account-info {
            flex-direction: column;
        }

        .form-body {
            padding: 18px;
        }

        .form-footer {
            padding: 13px 18px;
        }

    }

</style>

@push('scripts')

<script>

    function togglePassword(inputId, button) {

        const input = document.getElementById(inputId);
        const icon = button.querySelector('i');

        if (input.type === 'password') {

            input.type = 'text';

            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');

        } else {

            input.type = 'password';

            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');

        }

    }

</script>

@endpush

@endsection
