@extends('layouts.admin')

@section('title', 'User Details')
@section('page-title', 'User Details')

@section('content')

@php
    $isStudent = $user->UserRole === 'student';
    $isActive  = $user->AccountStatus !== 'Inactive';
    $roleLabel = $isStudent ? 'Student' : 'Bus Driver';

    $cardPath  = $user->UserMatricCard;
    $cardUrl   = $cardPath ? asset('storage/' . $cardPath) : null;
    $cardIsPdf = $cardPath && strtolower(pathinfo($cardPath, PATHINFO_EXTENSION)) === 'pdf';
@endphp

<div class="container-fluid px-0">

    {{-- ==========================================================
         BACK + FLASH MESSAGES
    =========================================================== --}}

    <div class="mb-3">
        <a href="{{ route('users.index', ['role' => $user->UserRole]) }}" class="back-button">
            <i class="bi bi-arrow-left"></i>
            Back to {{ $isStudent ? 'Students' : 'Bus Drivers' }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show ud-alert" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show ud-alert" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif


    {{-- ==========================================================
         SUMMARY HEADER
    =========================================================== --}}

    <div class="detail-card summary-header mb-4">

        <div>
            <div class="role-label">{{ $roleLabel }}</div>
            <h3>{{ $user->UserName }}</h3>
            <div class="summary-sub">
                {{ $user->UserEmail }}
                @if($isStudent && $user->UserMatricNo)
                    <span class="mx-1">&middot;</span>
                    {{ $user->UserMatricNo }}
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">

            @if($user->IsVerify)
                <span class="status-badge verified">
                    <i class="bi bi-check-circle-fill"></i>
                    Verified
                </span>
            @else
                <span class="status-badge pending">
                    <i class="bi bi-hourglass-split"></i>
                    Pending Verification
                </span>
            @endif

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

        </div>

    </div>


    {{-- Pending verification hint --}}
    @if($isStudent && !$user->IsVerify)
        <div class="hint-box mb-4">
            <i class="bi bi-info-circle"></i>
            <div>
                <strong>This student is waiting for verification.</strong>
                Check that the name and matric number match the uploaded matric card,
                then click <strong>Verify Student</strong> on the right.
            </div>
        </div>
    @endif


    <div class="row g-4">

        {{-- ==========================================================
             LEFT: ACCOUNT INFORMATION
        =========================================================== --}}

        <div class="{{ $isStudent ? 'col-lg-7' : 'col-lg-8' }}">

            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>Account Information</h4>
                </div>

                <div class="information-section">

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person"></i> Full Name</div>
                        <div class="information-value">{{ $user->UserName }}</div>
                    </div>

                    @if($isStudent)
                        <div class="information-row">
                            <div class="information-label"><i class="bi bi-card-text"></i> Matric Number</div>
                            <div class="information-value">{{ $user->UserMatricNo ?? 'Not provided' }}</div>
                        </div>
                    @endif

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-envelope"></i> Email Address</div>
                        <div class="information-value">{{ $user->UserEmail }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-telephone"></i> Contact Number</div>
                        <div class="information-value">{{ $user->UserContact ?? 'Not provided' }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person-badge"></i> Role</div>
                        <div class="information-value">{{ $roleLabel }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-calendar3"></i> Registered On</div>
                        <div class="information-value">
                            {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : '-' }}
                        </div>
                    </div>

                </div>

            </div>

        </div>


        {{-- ==========================================================
             RIGHT: MATRIC CARD + ACTIONS
        =========================================================== --}}

        <div class="{{ $isStudent ? 'col-lg-5' : 'col-lg-4' }}">

            {{-- Matric card (students only) --}}
            @if($isStudent)

                <div class="detail-card mb-4">

                    <div class="detail-card-header">
                        <h4>Matric Card</h4>
                    </div>

                    <div class="matric-card-section">

                        @if($cardUrl && !$cardIsPdf)

                            <a href="{{ $cardUrl }}" target="_blank" class="matric-card-preview" title="Open full size">
                                <img src="{{ $cardUrl }}" alt="Matric card of {{ $user->UserName }}" class="matric-card-image">
                            </a>

                            <a href="{{ $cardUrl }}" target="_blank" class="btn-view-card">
                                <i class="bi bi-arrows-fullscreen me-2"></i>
                                Open Full Size
                            </a>

                        @elseif($cardUrl && $cardIsPdf)

                            <div class="no-document">
                                <i class="bi bi-file-earmark-pdf"></i>
                                <h6>Matric card uploaded as PDF</h6>
                            </div>

                            <a href="{{ $cardUrl }}" target="_blank" class="btn-view-card">
                                <i class="bi bi-box-arrow-up-right me-2"></i>
                                Open PDF
                            </a>

                        @else

                            <div class="no-document">
                                <i class="bi bi-card-image"></i>
                                <h6>No matric card uploaded</h6>
                                <p>This student cannot be verified until a matric card is uploaded.</p>
                            </div>

                        @endif

                    </div>

                </div>

            @endif


            {{-- Actions --}}
            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>Actions</h4>
                </div>

                <div class="actions-section">

                    {{-- Verification (students only) --}}
                    @if($isStudent)

                        <div class="action-group">

                            <div class="action-group-title">Verification</div>

                            @if(!$user->IsVerify)

                                <p class="action-note">
                                    Verify only if the matric card matches the student's name and matric number.
                                </p>

                                <form action="{{ route('users.verify', $user->UserID) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="btn-action-full verify"
                                            {{ $cardUrl ? '' : 'disabled' }}
                                            onclick="return confirm('Verify {{ addslashes($user->UserName) }}?\n\nMake sure the matric card matches the student details.')">
                                        <i class="bi bi-check-lg"></i>
                                        Verify Student
                                    </button>
                                </form>

                            @else

                                <p class="action-note">This student is verified.</p>

                                <form action="{{ route('users.reject', $user->UserID) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="btn-action-full outline-secondary"
                                            onclick="return confirm('Remove verification for {{ addslashes($user->UserName) }}?\n\nThe student will go back to Pending.')">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                        Remove Verification
                                    </button>
                                </form>

                            @endif

                        </div>

                    @endif


                    {{-- Account access --}}
                    <div class="action-group">

                        <div class="action-group-title">Account Access</div>

                        @if($isActive)

                            <p class="action-note">
                                The {{ strtolower($roleLabel) }} can log in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.deactivate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full outline-secondary"
                                        onclick="return confirm('Deactivate {{ addslashes($user->UserName) }}?\n\nThey will be logged out and cannot use the StudyRide app until reactivated.')">
                                    <i class="bi bi-slash-circle"></i>
                                    Deactivate Account
                                </button>
                            </form>

                        @else

                            <p class="action-note">
                                This account is deactivated and cannot log in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.activate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full activate"
                                        onclick="return confirm('Activate {{ addslashes($user->UserName) }}?')">
                                    <i class="bi bi-check-circle"></i>
                                    Activate Account
                                </button>
                            </form>

                        @endif

                    </div>


                    {{-- Danger zone --}}
                    <div class="action-group mb-0">

                        <div class="action-group-title text-danger">Danger Zone</div>

                        @if($isStudent)

                            <p class="action-note">
                                Deleting also removes this student's bus check-ins and submitted reports.
                            </p>

                            <form action="{{ route('users.destroy', $user->UserID) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn-action-full danger"
                                        onclick="return confirm('Permanently delete {{ addslashes($user->UserName) }}?\n\nThis also deletes their bus check-ins and submitted reports. This cannot be undone.')">
                                    <i class="bi bi-trash"></i>
                                    Delete Student Account
                                </button>
                            </form>

                        @else

                            <p class="action-note">
                                Bus driver accounts are edited and deleted in
                                <a href="{{ route('drivers.index') }}">Manage Bus Driver</a>.
                            </p>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


@push('styles')

<style>

    .ud-alert {
        font-size: 13px;
        border-radius: 10px;
    }


    /* Back */

    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #4B5A70;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
    }

    .back-button:hover {
        color: #08BBD0;
    }


    /* Cards */

    .detail-card {
        background: #ffffff;
        border: 1px solid #e7ebef;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
        overflow: hidden;
    }

    .detail-card-header {
        padding: 16px 22px;
        border-bottom: 1px solid #edf0f3;
    }

    .detail-card-header h4 {
        margin: 0;
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
    }


    /* Summary header */

    .summary-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 20px 24px;
    }

    .summary-header h3 {
        margin: 6px 0 4px;
        color: #17253A;
        font-size: 20px;
        font-weight: 700;
    }

    .summary-sub {
        color: #8994A5;
        font-size: 13px;
    }

    .role-label {
        display: inline-block;
        color: #2C7C96;
        background: #edf7f9;
        padding: 3px 9px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 600;
    }


    /* Hint */

    .hint-box {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px 16px;
        border-radius: 10px;
        background: #fff8eb;
        border: 1px solid #ffe2a8;
        color: #7a5a14;
        font-size: 13px;
        line-height: 1.5;
    }

    .hint-box > i {
        color: #e18a00;
        font-size: 17px;
    }


    /* Information rows */

    .information-section {
        padding: 4px 22px;
    }

    .information-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 14px 0;
        border-bottom: 1px solid #edf0f3;
    }

    .information-row:last-child {
        border-bottom: none;
    }

    .information-label {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #8994A5;
        font-size: 13px;
    }

    .information-label i {
        font-size: 15px;
    }

    .information-value {
        color: #17253A;
        font-size: 13px;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }


    /* Status badges */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-badge.verified { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.pending  { color: #c77c00; background: rgba(255, 193, 7, 0.15); }
    .status-badge.active   { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.inactive { color: #6c757d; background: #eef0f2; }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }


    /* Matric card */

    .matric-card-section {
        padding: 20px 22px;
    }

    .matric-card-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 200px;
        border-radius: 10px;
        background: #f5f7f9;
        border: 1px solid #e4e9ee;
        overflow: hidden;
        cursor: zoom-in;
    }

    .matric-card-image {
        display: block;
        width: 100%;
        max-height: 320px;
        object-fit: contain;
    }

    .btn-view-card {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 12px;
        padding: 9px;
        border: 1px solid #08BBD0;
        border-radius: 8px;
        color: #08A3B5;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .btn-view-card:hover {
        background: #08BBD0;
        color: #ffffff;
    }

    .no-document {
        min-height: 180px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #8994A5;
    }

    .no-document i {
        font-size: 40px;
        margin-bottom: 10px;
        color: #b8c3ce;
    }

    .no-document h6 {
        margin-bottom: 5px;
        color: #4B5A70;
        font-weight: 600;
    }

    .no-document p {
        margin: 0;
        font-size: 12px;
    }


    /* Actions */

    .actions-section {
        padding: 18px 22px;
    }

    .action-group {
        margin-bottom: 20px;
        padding-bottom: 18px;
        border-bottom: 1px solid #edf0f3;
    }

    .action-group.mb-0 {
        padding-bottom: 0;
        border-bottom: none;
    }

    .action-group-title {
        margin-bottom: 8px;
        color: #17253A;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .action-note {
        margin-bottom: 10px;
        color: #8994A5;
        font-size: 12px;
        line-height: 1.5;
    }

    .action-note a {
        color: #08A3B5;
        font-weight: 600;
    }

    .btn-action-full {
        width: 100%;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 14px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .btn-action-full:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-action-full.verify {
        background: #198754;
        color: #ffffff;
    }

    .btn-action-full.verify:hover:not(:disabled) {
        background: #157347;
    }

    .btn-action-full.activate {
        background: #ffffff;
        color: #198754;
        border-color: rgba(25, 135, 84, 0.4);
    }

    .btn-action-full.activate:hover {
        background: #198754;
        color: #ffffff;
    }

    .btn-action-full.outline-secondary {
        background: #ffffff;
        color: #4B5A70;
        border-color: #dfe5eb;
    }

    .btn-action-full.outline-secondary:hover {
        background: #6c757d;
        border-color: #6c757d;
        color: #ffffff;
    }

    .btn-action-full.danger {
        background: rgba(220, 53, 69, 0.08);
        color: #dc3545;
    }

    .btn-action-full.danger:hover {
        background: #dc3545;
        color: #ffffff;
    }


    /* Responsive */

    @media (max-width: 768px) {

        .information-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }

        .information-value {
            text-align: left;
        }

    }

</style>

@endpush

@endsection@extends('layouts.admin')

@section('title', 'User Details')
@section('page-title', 'User Details')

@section('content')

@php
    $isStudent = $user->UserRole === 'student';
    $isActive  = $user->AccountStatus !== 'Inactive';
    $roleLabel = $isStudent ? 'Student' : 'Bus Driver';

    $cardPath  = $user->UserMatricCard;
    $cardUrl   = $cardPath ? asset('storage/' . $cardPath) : null;
    $cardIsPdf = $cardPath && strtolower(pathinfo($cardPath, PATHINFO_EXTENSION)) === 'pdf';
@endphp

<div class="container-fluid px-0">

    {{-- ==========================================================
         BACK + FLASH MESSAGES
    =========================================================== --}}

    <div class="mb-3">
        <a href="{{ route('users.index', ['role' => $user->UserRole]) }}" class="back-button">
            <i class="bi bi-arrow-left"></i>
            Back to {{ $isStudent ? 'Students' : 'Bus Drivers' }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show ud-alert" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show ud-alert" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif


    {{-- ==========================================================
         SUMMARY HEADER
    =========================================================== --}}

    <div class="detail-card summary-header mb-4">

        <div>
            <div class="role-label">{{ $roleLabel }}</div>
            <h3>{{ $user->UserName }}</h3>
            <div class="summary-sub">
                {{ $user->UserEmail }}
                @if($isStudent && $user->UserMatricNo)
                    <span class="mx-1">&middot;</span>
                    {{ $user->UserMatricNo }}
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">

            @if($user->IsVerify)
                <span class="status-badge verified">
                    <i class="bi bi-check-circle-fill"></i>
                    Verified
                </span>
            @else
                <span class="status-badge pending">
                    <i class="bi bi-hourglass-split"></i>
                    Pending Verification
                </span>
            @endif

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

        </div>

    </div>


    {{-- Pending verification hint --}}
    @if($isStudent && !$user->IsVerify)
        <div class="hint-box mb-4">
            <i class="bi bi-info-circle"></i>
            <div>
                <strong>This student is waiting for verification.</strong>
                Check that the name and matric number match the uploaded matric card,
                then click <strong>Verify Student</strong> on the right.
            </div>
        </div>
    @endif


    <div class="row g-4">

        {{-- ==========================================================
             LEFT: ACCOUNT INFORMATION
        =========================================================== --}}

        <div class="{{ $isStudent ? 'col-lg-7' : 'col-lg-8' }}">

            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>Account Information</h4>
                </div>

                <div class="information-section">

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person"></i> Full Name</div>
                        <div class="information-value">{{ $user->UserName }}</div>
                    </div>

                    @if($isStudent)
                        <div class="information-row">
                            <div class="information-label"><i class="bi bi-card-text"></i> Matric Number</div>
                            <div class="information-value">{{ $user->UserMatricNo ?? 'Not provided' }}</div>
                        </div>
                    @endif

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-envelope"></i> Email Address</div>
                        <div class="information-value">{{ $user->UserEmail }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-telephone"></i> Contact Number</div>
                        <div class="information-value">{{ $user->UserContact ?? 'Not provided' }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person-badge"></i> Role</div>
                        <div class="information-value">{{ $roleLabel }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-calendar3"></i> Registered On</div>
                        <div class="information-value">
                            {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : '-' }}
                        </div>
                    </div>

                </div>

            </div>

        </div>


        {{-- ==========================================================
             RIGHT: MATRIC CARD + ACTIONS
        =========================================================== --}}

        <div class="{{ $isStudent ? 'col-lg-5' : 'col-lg-4' }}">

            {{-- Matric card (students only) --}}
            @if($isStudent)

                <div class="detail-card mb-4">

                    <div class="detail-card-header">
                        <h4>Matric Card</h4>
                    </div>

                    <div class="matric-card-section">

                        @if($cardUrl && !$cardIsPdf)

                            <a href="{{ $cardUrl }}" target="_blank" class="matric-card-preview" title="Open full size">
                                <img src="{{ $cardUrl }}" alt="Matric card of {{ $user->UserName }}" class="matric-card-image">
                            </a>

                            <a href="{{ $cardUrl }}" target="_blank" class="btn-view-card">
                                <i class="bi bi-arrows-fullscreen me-2"></i>
                                Open Full Size
                            </a>

                        @elseif($cardUrl && $cardIsPdf)

                            <div class="no-document">
                                <i class="bi bi-file-earmark-pdf"></i>
                                <h6>Matric card uploaded as PDF</h6>
                            </div>

                            <a href="{{ $cardUrl }}" target="_blank" class="btn-view-card">
                                <i class="bi bi-box-arrow-up-right me-2"></i>
                                Open PDF
                            </a>

                        @else

                            <div class="no-document">
                                <i class="bi bi-card-image"></i>
                                <h6>No matric card uploaded</h6>
                                <p>This student cannot be verified until a matric card is uploaded.</p>
                            </div>

                        @endif

                    </div>

                </div>

            @endif


            {{-- Actions --}}
            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>Actions</h4>
                </div>

                <div class="actions-section">

                    {{-- Verification (students only) --}}
                    @if($isStudent)

                        <div class="action-group">

                            <div class="action-group-title">Verification</div>

                            @if(!$user->IsVerify)

                                <p class="action-note">
                                    Verify only if the matric card matches the student's name and matric number.
                                </p>

                                <form action="{{ route('users.verify', $user->UserID) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="btn-action-full verify"
                                            {{ $cardUrl ? '' : 'disabled' }}
                                            onclick="return confirm('Verify {{ addslashes($user->UserName) }}?\n\nMake sure the matric card matches the student details.')">
                                        <i class="bi bi-check-lg"></i>
                                        Verify Student
                                    </button>
                                </form>

                            @else

                                <p class="action-note">This student is verified.</p>

                                <form action="{{ route('users.reject', $user->UserID) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="btn-action-full outline-secondary"
                                            onclick="return confirm('Remove verification for {{ addslashes($user->UserName) }}?\n\nThe student will go back to Pending.')">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                        Remove Verification
                                    </button>
                                </form>

                            @endif

                        </div>

                    @endif


                    {{-- Account access --}}
                    <div class="action-group">

                        <div class="action-group-title">Account Access</div>

                        @if($isActive)

                            <p class="action-note">
                                The {{ strtolower($roleLabel) }} can log in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.deactivate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full outline-secondary"
                                        onclick="return confirm('Deactivate {{ addslashes($user->UserName) }}?\n\nThey will be logged out and cannot use the StudyRide app until reactivated.')">
                                    <i class="bi bi-slash-circle"></i>
                                    Deactivate Account
                                </button>
                            </form>

                        @else

                            <p class="action-note">
                                This account is deactivated and cannot log in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.activate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full activate"
                                        onclick="return confirm('Activate {{ addslashes($user->UserName) }}?')">
                                    <i class="bi bi-check-circle"></i>
                                    Activate Account
                                </button>
                            </form>

                        @endif

                    </div>


                    {{-- Danger zone --}}
                    <div class="action-group mb-0">

                        <div class="action-group-title text-danger">Danger Zone</div>

                        @if($isStudent)

                            <p class="action-note">
                                Deleting also removes this student's bus check-ins and submitted reports.
                            </p>

                            <form action="{{ route('users.destroy', $user->UserID) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn-action-full danger"
                                        onclick="return confirm('Permanently delete {{ addslashes($user->UserName) }}?\n\nThis also deletes their bus check-ins and submitted reports. This cannot be undone.')">
                                    <i class="bi bi-trash"></i>
                                    Delete Student Account
                                </button>
                            </form>

                        @else

                            <p class="action-note">
                                Bus driver accounts are edited and deleted in
                                <a href="{{ route('drivers.index') }}">Manage Bus Driver</a>.
                            </p>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


@push('styles')

<style>

    .ud-alert {
        font-size: 13px;
        border-radius: 10px;
    }


    /* Back */

    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #4B5A70;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
    }

    .back-button:hover {
        color: #08BBD0;
    }


    /* Cards */

    .detail-card {
        background: #ffffff;
        border: 1px solid #e7ebef;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
        overflow: hidden;
    }

    .detail-card-header {
        padding: 16px 22px;
        border-bottom: 1px solid #edf0f3;
    }

    .detail-card-header h4 {
        margin: 0;
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
    }


    /* Summary header */

    .summary-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 20px 24px;
    }

    .summary-header h3 {
        margin: 6px 0 4px;
        color: #17253A;
        font-size: 20px;
        font-weight: 700;
    }

    .summary-sub {
        color: #8994A5;
        font-size: 13px;
    }

    .role-label {
        display: inline-block;
        color: #2C7C96;
        background: #edf7f9;
        padding: 3px 9px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 600;
    }


    /* Hint */

    .hint-box {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px 16px;
        border-radius: 10px;
        background: #fff8eb;
        border: 1px solid #ffe2a8;
        color: #7a5a14;
        font-size: 13px;
        line-height: 1.5;
    }

    .hint-box > i {
        color: #e18a00;
        font-size: 17px;
    }


    /* Information rows */

    .information-section {
        padding: 4px 22px;
    }

    .information-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 14px 0;
        border-bottom: 1px solid #edf0f3;
    }

    .information-row:last-child {
        border-bottom: none;
    }

    .information-label {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #8994A5;
        font-size: 13px;
    }

    .information-label i {
        font-size: 15px;
    }

    .information-value {
        color: #17253A;
        font-size: 13px;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }


    /* Status badges */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-badge.verified { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.pending  { color: #c77c00; background: rgba(255, 193, 7, 0.15); }
    .status-badge.active   { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.inactive { color: #6c757d; background: #eef0f2; }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }


    /* Matric card */

    .matric-card-section {
        padding: 20px 22px;
    }

    .matric-card-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 200px;
        border-radius: 10px;
        background: #f5f7f9;
        border: 1px solid #e4e9ee;
        overflow: hidden;
        cursor: zoom-in;
    }

    .matric-card-image {
        display: block;
        width: 100%;
        max-height: 320px;
        object-fit: contain;
    }

    .btn-view-card {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 12px;
        padding: 9px;
        border: 1px solid #08BBD0;
        border-radius: 8px;
        color: #08A3B5;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .btn-view-card:hover {
        background: #08BBD0;
        color: #ffffff;
    }

    .no-document {
        min-height: 180px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #8994A5;
    }

    .no-document i {
        font-size: 40px;
        margin-bottom: 10px;
        color: #b8c3ce;
    }

    .no-document h6 {
        margin-bottom: 5px;
        color: #4B5A70;
        font-weight: 600;
    }

    .no-document p {
        margin: 0;
        font-size: 12px;
    }


    /* Actions */

    .actions-section {
        padding: 18px 22px;
    }

    .action-group {
        margin-bottom: 20px;
        padding-bottom: 18px;
        border-bottom: 1px solid #edf0f3;
    }

    .action-group.mb-0 {
        padding-bottom: 0;
        border-bottom: none;
    }

    .action-group-title {
        margin-bottom: 8px;
        color: #17253A;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .action-note {
        margin-bottom: 10px;
        color: #8994A5;
        font-size: 12px;
        line-height: 1.5;
    }

    .action-note a {
        color: #08A3B5;
        font-weight: 600;
    }

    .btn-action-full {
        width: 100%;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 14px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .btn-action-full:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-action-full.verify {
        background: #198754;
        color: #ffffff;
    }

    .btn-action-full.verify:hover:not(:disabled) {
        background: #157347;
    }

    .btn-action-full.activate {
        background: #ffffff;
        color: #198754;
        border-color: rgba(25, 135, 84, 0.4);
    }

    .btn-action-full.activate:hover {
        background: #198754;
        color: #ffffff;
    }

    .btn-action-full.outline-secondary {
        background: #ffffff;
        color: #4B5A70;
        border-color: #dfe5eb;
    }

    .btn-action-full.outline-secondary:hover {
        background: #6c757d;
        border-color: #6c757d;
        color: #ffffff;
    }

    .btn-action-full.danger {
        background: rgba(220, 53, 69, 0.08);
        color: #dc3545;
    }

    .btn-action-full.danger:hover {
        background: #dc3545;
        color: #ffffff;
    }


    /* Responsive */

    @media (max-width: 768px) {

        .information-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }

        .information-value {
            text-align: left;
        }

    }

</style>

@endpush

@endsection