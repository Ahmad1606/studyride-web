@extends('layouts.admin')

@section('title', 'Create Bus Driver')

@section('page-title', 'Create Bus Driver')

@push('styles')

<style>

    /* ==========================================================
       CREATE DRIVER
    ========================================================== */

    .create-driver-card {

        width: 100%;

        max-width: 850px;

        margin: 0 auto;

        background-color: #FFFFFF;

        border: 1px solid #E7EBEF;

        border-radius: 18px;

        padding: 28px;

        box-shadow: 0 4px 16px rgba(23, 37, 58, 0.04);
    }


    /* ==========================================================
       HEADER
    ========================================================== */

    .create-driver-header {

        display: flex;

        align-items: center;

        gap: 14px;

        margin-bottom: 28px;

        padding-bottom: 20px;

        border-bottom: 1px solid #EDF0F3;
    }


    .create-driver-icon {

        width: 48px;

        height: 48px;

        display: flex;

        align-items: center;

        justify-content: center;

        flex-shrink: 0;

        border-radius: 11px;

        background-color: rgba(8, 187, 208, 0.10);

        color: #08BBD0;

        font-size: 21px;
    }


    .create-driver-header h4 {

        margin: 0;

        color: #17253A;

        font-size: 19px;

        font-weight: 700;
    }


    .create-driver-header p {

        margin: 5px 0 0;

        color: #8994A5;

        font-size: 13px;
    }


    /* ==========================================================
       ALERT
    ========================================================== */

    .driver-alert {

        border: none;

        border-radius: 10px;

        font-size: 13px;
    }


    /* ==========================================================
       FORM SECTION
    ========================================================== */

    .form-section {

        margin-bottom: 28px;
    }


    .form-section:last-of-type {

        margin-bottom: 22px;
    }


    .form-section-title {

        display: flex;

        align-items: center;

        gap: 8px;

        margin-bottom: 17px;

        padding-bottom: 10px;

        border-bottom: 1px solid #EDF0F3;

        color: #17253A;

        font-size: 13px;

        font-weight: 700;
    }


    .form-section-title i {

        color: #08BBD0;

        font-size: 15px;
    }


    /* ==========================================================
       LABEL
    ========================================================== */

    .driver-form-label {

        display: block;

        margin-bottom: 6px;

        color: #4B5A70;

        font-size: 12px;

        font-weight: 600;
    }


    .driver-form-label .required {

        color: #DC3545;
    }


    /* ==========================================================
       INPUT
    ========================================================== */

    .driver-form-control {

        width: 100%;

        height: 42px;

        padding: 0 12px;

        border: 1px solid #DFE5EB;

        border-radius: 8px;

        background-color: #FFFFFF;

        color: #4B5A70;

        outline: none;

        font-size: 13px;

        transition: all 0.2s ease;
    }


    .driver-form-control:focus {

        border-color: #08BBD0;

        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.08);
    }


    .driver-form-control::placeholder {

        color: #ADB6C2;
    }


    .driver-form-control.is-invalid {

        border-color: #DC3545;
    }


    /* ==========================================================
       PASSWORD
    ========================================================== */

    .password-wrapper {

        position: relative;
    }


    .password-wrapper .driver-form-control {

        padding-right: 43px;
    }


    .password-toggle {

        position: absolute;

        top: 50%;

        right: 11px;

        transform: translateY(-50%);

        width: 28px;

        height: 28px;

        display: flex;

        align-items: center;

        justify-content: center;

        border: none;

        background-color: transparent;

        color: #8994A5;

        cursor: pointer;
    }


    .password-toggle:hover {

        color: #08BBD0;
    }


    /* ==========================================================
       ERROR
    ========================================================== */

    .field-error {

        margin-top: 5px;

        color: #DC3545;

        font-size: 11px;
    }


    /* ==========================================================
       INFORMATION BOX
    ========================================================== */

    .driver-info-box {

        display: flex;

        align-items: flex-start;

        gap: 10px;

        margin-bottom: 25px;

        padding: 14px;

        border: 1px solid rgba(8, 187, 208, 0.15);

        border-radius: 9px;

        background-color: rgba(8, 187, 208, 0.06);
    }


    .driver-info-box > i {

        color: #08BBD0;

        font-size: 17px;
    }


    .driver-info-box strong {

        display: block;

        margin-bottom: 3px;

        color: #2C7C96;

        font-size: 12px;
    }


    .driver-info-box p {

        margin: 0;

        color: #6F7C8D;

        font-size: 11px;

        line-height: 1.5;
    }


    /* ==========================================================
       FORM ACTIONS
    ========================================================== */

    .form-actions {

        display: flex;

        align-items: center;

        justify-content: flex-end;

        gap: 9px;

        padding-top: 20px;

        border-top: 1px solid #EDF0F3;
    }


    .btn-cancel {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        height: 40px;

        padding: 0 18px;

        border: 1px solid #DFE5EB;

        border-radius: 8px;

        background-color: #FFFFFF;

        color: #4B5A70;

        font-size: 13px;

        font-weight: 600;

        text-decoration: none;

        transition: all 0.2s ease;
    }


    .btn-cancel:hover {

        background-color: #F5F7F9;

        color: #4B5A70;
    }


    .btn-create {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        gap: 7px;

        height: 40px;

        padding: 0 18px;

        border: none;

        border-radius: 8px;

        background-color: #08BBD0;

        color: #FFFFFF;

        font-size: 13px;

        font-weight: 600;

        transition: all 0.2s ease;
    }


    .btn-create:hover {

        background-color: #2C7C96;

        color: #FFFFFF;
    }


    /* ==========================================================
       RESPONSIVE
    ========================================================== */

    @media (max-width: 767px) {

        .create-driver-card {

            padding: 20px;

        }


        .form-actions {

            flex-direction: column-reverse;

        }


        .btn-cancel,
        .btn-create {

            width: 100%;

        }

    }

</style>

@endpush

@section('content')

<div class="container-fluid px-0">


{{-- ======================================================
     VALIDATION ERRORS
======================================================= --}}

@if($errors->any())

    <div
        class="alert alert-danger driver-alert alert-dismissible fade show"
        role="alert"
    >

        <strong>
            Please check the following:
        </strong>

        <ul class="mb-0 mt-2">

            @foreach($errors->all() as $error)

                <li>
                    {{ $error }}
                </li>

            @endforeach

        </ul>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

@endif


{{-- ======================================================
     MAIN CARD
======================================================= --}}

<div class="create-driver-card">


    {{-- ==================================================
         HEADER
    =================================================== --}}

    <div class="create-driver-header">

        <div class="create-driver-icon">

            <i class="bi bi-person-plus"></i>

        </div>


        <div>

            <h4>
                Create Bus Driver Account
            </h4>

            <p>
                Register a new university bus driver account.
            </p>

        </div>

    </div>


    {{-- ==================================================
         FORM
    =================================================== --}}

    <form
        action="{{ route('drivers.store') }}"
        method="POST"
    >

        @csrf


        {{-- ==================================================
             PERSONAL INFORMATION
        =================================================== --}}

        <div class="form-section">

            <div class="form-section-title">

                <i class="bi bi-person"></i>

                Personal Information

            </div>


            <div class="row">


                {{-- Name --}}

                <div class="col-md-6 mb-3">

                    <label
                        for="UserName"
                        class="driver-form-label"
                    >

                        Full Name

                        <span class="required">*</span>

                    </label>


                    <input
                        type="text"
                        id="UserName"
                        name="UserName"
                        value="{{ old('UserName') }}"
                        class="driver-form-control @error('UserName') is-invalid @enderror"
                        placeholder="Enter driver's full name"
                        required
                    >


                    @error('UserName')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- Contact --}}

                <div class="col-md-6 mb-3">

                    <label
                        for="UserContact"
                        class="driver-form-label"
                    >

                        Contact Number

                        <span class="required">*</span>

                    </label>


                    <input
                        type="text"
                        id="UserContact"
                        name="UserContact"
                        value="{{ old('UserContact') }}"
                        class="driver-form-control @error('UserContact') is-invalid @enderror"
                        placeholder="e.g. 012-3456789"
                        required
                    >


                    @error('UserContact')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

            </div>

        </div>


        {{-- ==================================================
             ACCOUNT INFORMATION
        =================================================== --}}

        <div class="form-section">

            <div class="form-section-title">

                <i class="bi bi-person-vcard"></i>

                Account Information

            </div>


            {{-- Email --}}

            <div class="mb-3">

                <label
                    for="UserEmail"
                    class="driver-form-label"
                >

                    Email Address

                    <span class="required">*</span>

                </label>


                <input
                    type="email"
                    id="UserEmail"
                    name="UserEmail"
                    value="{{ old('UserEmail') }}"
                    class="driver-form-control @error('UserEmail') is-invalid @enderror"
                    placeholder="Enter driver's email address"
                    required
                >


                @error('UserEmail')

                    <div class="field-error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            <div class="row">


                {{-- Password --}}

                <div class="col-md-6 mb-3">

                    <label
                        for="Password"
                        class="driver-form-label"
                    >

                        Password

                        <span class="required">*</span>

                    </label>


                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="Password"
                            name="Password"
                            class="driver-form-control @error('Password') is-invalid @enderror"
                            placeholder="Minimum 8 characters"
                            required
                        >


                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword('Password', this)"
                            aria-label="Show password"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>


                    @error('Password')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- Confirm Password --}}

                <div class="col-md-6 mb-3">

                    <label
                        for="Password_confirmation"
                        class="driver-form-label"
                    >

                        Confirm Password

                        <span class="required">*</span>

                    </label>


                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="Password_confirmation"
                            name="Password_confirmation"
                            class="driver-form-control"
                            placeholder="Re-enter password"
                            required
                        >


                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword(
                                'Password_confirmation',
                                this
                            )"
                            aria-label="Show password"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

            </div>

        </div>


        {{-- ==================================================
             INFORMATION
        =================================================== --}}

        <div class="driver-info-box">

            <i class="bi bi-info-circle"></i>

            <div>

                <strong>
                    Bus Driver Account
                </strong>

                <p>
                    This account will automatically be registered
                    with the Bus Driver role and verified by the
                    administrator.
                </p>

            </div>

        </div>


        {{-- ==================================================
             ACTIONS
        =================================================== --}}

        <div class="form-actions">

            <a
                href="{{ route('drivers.index') }}"
                class="btn-cancel"
            >

                Cancel

            </a>


            <button
                type="submit"
                class="btn-create"
            >

                <i class="bi bi-person-plus"></i>

                Create Bus Driver

            </button>

        </div>

    </form>

</div>


</div>

@endsection

@push('scripts')

<script>

    function togglePassword(inputId, button)
    {
        const input = document.getElementById(inputId);

        const icon = button.querySelector('i');


        if (input.type === 'password') {

            input.type = 'text';

            icon.classList.remove('bi-eye');

            icon.classList.add('bi-eye-slash');

            button.setAttribute(
                'aria-label',
                'Hide password'
            );

        } else {

            input.type = 'password';

            icon.classList.remove('bi-eye-slash');

            icon.classList.add('bi-eye');

            button.setAttribute(
                'aria-label',
                'Show password'
            );

        }
    }

</script>

@endpush
