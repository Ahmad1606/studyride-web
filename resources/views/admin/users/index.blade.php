@extends('layouts.admin')

@section('title', 'Manage Users')
@section('page-title', 'Manage Users')

@section('content')

<div class="container-fluid px-0">

    {{-- ==========================================================
         FLASH MESSAGES
    =========================================================== --}}

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show um-alert" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show um-alert" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif


    {{-- ==========================================================
         TABS
    =========================================================== --}}

    <div class="user-tabs mb-4">

        <a href="{{ route('users.index', ['role' => 'student']) }}"
           class="user-tab {{ $role === 'student' ? 'active' : '' }}">
            <i class="bi bi-people me-2"></i>
            Students
            <span class="tab-count">{{ $studentCount }}</span>
        </a>

        <a href="{{ route('users.index', ['role' => 'bus_driver']) }}"
           class="user-tab {{ $role === 'bus_driver' ? 'active' : '' }}">
            <i class="bi bi-person-badge me-2"></i>
            Bus Drivers
            <span class="tab-count">{{ $driverCount }}</span>
        </a>

    </div>


    {{-- ==========================================================
         SUMMARY CARDS
    =========================================================== --}}

    @php
        $roleLabel   = $role === 'student' ? 'Students' : 'Bus Drivers';
        $activeCount = $totalCount - $inactiveCount;
    @endphp

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-icon icon-total">
                    <i class="bi {{ $role === 'student' ? 'bi-people' : 'bi-person-badge' }}"></i>
                </div>
                <div>
                    <div class="summary-number">{{ $totalCount }}</div>
                    <div class="summary-label">Total {{ $roleLabel }}</div>
                </div>
            </div>
        </div>

        @if($role === 'student')

            <div class="col-md-4">
                <a href="{{ route('users.index', ['role' => 'student', 'verification' => 'unverified']) }}"
                   class="summary-card summary-link">
                    <div class="summary-icon icon-pending">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="summary-number">{{ $unverifiedCount }}</div>
                        <div class="summary-label">Waiting for Verification</div>
                    </div>
                    @if($unverifiedCount > 0)
                        <i class="bi bi-chevron-right summary-arrow"></i>
                    @endif
                </a>
            </div>

        @else

            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-icon icon-active">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <div class="summary-number">{{ $activeCount }}</div>
                        <div class="summary-label">Active Accounts</div>
                    </div>
                </div>
            </div>

        @endif

        <div class="col-md-4">
            <a href="{{ route('users.index', ['role' => $role, 'status' => 'Inactive']) }}"
               class="summary-card summary-link">
                <div class="summary-icon icon-inactive">
                    <i class="bi bi-slash-circle"></i>
                </div>
                <div>
                    <div class="summary-number">{{ $inactiveCount }}</div>
                    <div class="summary-label">Deactivated Accounts</div>
                </div>
                @if($inactiveCount > 0)
                    <i class="bi bi-chevron-right summary-arrow"></i>
                @endif
            </a>
        </div>

    </div>


    {{-- ==========================================================
         ROLE CONTENT
    =========================================================== --}}

    @if($role === 'student')
        @include('admin.users.students')
    @else
        @include('admin.users.drivers')
    @endif

</div>


@push('styles')

<style>

    /* Alerts */

    .um-alert {
        font-size: 13px;
        border-radius: 10px;
    }


    /* Tabs */

    .user-tabs {
        display: flex;
        gap: 5px;
        border-bottom: 1px solid #e5e9ef;
    }

    .user-tab {
        display: inline-flex;
        align-items: center;
        padding: 12px 20px;
        color: #8994A5;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        border-bottom: 3px solid transparent;
        transition: all 0.2s ease;
    }

    .user-tab:hover {
        color: #08BBD0;
    }

    .user-tab.active {
        color: #08BBD0;
        border-bottom-color: #08BBD0;
    }

    .tab-count {
        margin-left: 8px;
        padding: 2px 8px;
        border-radius: 20px;
        background: #eef1f4;
        color: #6b778a;
        font-size: 11px;
    }

    .user-tab.active .tab-count {
        background: rgba(8, 187, 208, 0.12);
        color: #08A3B5;
    }


    /* Summary cards */

    .summary-card {
        position: relative;
        display: flex;
        align-items: center;
        gap: 14px;
        height: 100%;
        padding: 18px 20px;
        background: #ffffff;
        border: 1px solid #e8edf2;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .summary-link:hover {
        border-color: #08BBD0;
        box-shadow: 0 4px 14px rgba(8, 187, 208, 0.12);
    }

    .summary-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
    }

    .icon-total    { background: #e5f7fa; color: #08A3B5; }
    .icon-pending  { background: #fff4df; color: #e18a00; }
    .icon-active   { background: #e8f7ee; color: #198754; }
    .icon-inactive { background: #f1f3f5; color: #6c757d; }

    .summary-number {
        color: #17253A;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.1;
    }

    .summary-label {
        color: #8994A5;
        font-size: 12px;
        margin-top: 2px;
    }

    .summary-arrow {
        position: absolute;
        right: 18px;
        color: #b8c0ca;
    }


    /* Main card */

    .user-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e8edf2;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
        overflow: hidden;
    }

    .user-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 20px 24px;
        border-bottom: 1px solid #edf0f3;
    }

    .user-card-header h4 {
        margin: 0;
        color: #17253A;
        font-size: 17px;
        font-weight: 700;
    }

    .user-card-header p {
        margin: 4px 0 0;
        color: #8994A5;
        font-size: 13px;
    }


    /* Toolbar (search + filters) */

    .toolbar {
        padding: 16px 24px;
        background: #fafbfc;
        border-bottom: 1px solid #edf0f3;
    }

    .toolbar .form-label {
        color: #6b778a;
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .toolbar .form-control,
    .toolbar .form-select {
        height: 40px;
        border: 1px solid #dfe5eb;
        border-radius: 8px;
        font-size: 13px;
        box-shadow: none;
    }

    .toolbar .form-control:focus,
    .toolbar .form-select:focus {
        border-color: #08BBD0;
        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.08);
    }

    .search-box {
        position: relative;
    }

    .search-box > i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #8994A5;
    }

    .search-box .form-control {
        padding-left: 38px;
    }

    .btn-filter {
        height: 40px;
        padding: 0 16px;
        border: none;
        border-radius: 8px;
        background: #08BBD0;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-filter:hover {
        background: #2C7C96;
        color: #ffffff;
    }

    .btn-reset {
        height: 40px;
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        border: 1px solid #dfe5eb;
        border-radius: 8px;
        background: #ffffff;
        color: #4B5A70;
        font-size: 13px;
        text-decoration: none;
    }

    .btn-reset:hover {
        background: #f5f7f9;
        color: #17253A;
    }


    /* Table */

    .user-table {
        margin: 0;
    }

    .user-table thead th {
        background: #f8fafb;
        color: #8994A5;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 13px 20px;
        border-bottom: 1px solid #e8edf2;
        white-space: nowrap;
    }

    .user-table tbody td {
        padding: 14px 20px;
        vertical-align: middle;
        border-bottom: 1px solid #f0f2f5;
        color: #4B5A70;
        font-size: 13px;
    }

    .user-table tbody tr:hover {
        background: #fbfdfe;
    }

    .user-table tbody tr.row-inactive td {
        background: #fcfcfd;
    }

    .user-table tbody tr.row-inactive .user-name {
        color: #8994A5;
    }

    .user-name {
        color: #17253A;
        font-size: 13px;
        font-weight: 600;
    }

    .not-available {
        color: #b8c0ca;
    }


    /* Status badges */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-badge.verified   { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.pending    { color: #c77c00; background: rgba(255, 193, 7, 0.15); }
    .status-badge.active     { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.inactive   { color: #6c757d; background: #eef0f2; }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }


    /* Action buttons */

    .action-buttons {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .btn-act {
        height: 32px;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 7px;
        border: 1px solid transparent;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .btn-act.view {
        color: #2C7C96;
        background: rgba(44, 124, 150, 0.08);
    }

    .btn-act.view:hover {
        background: #2C7C96;
        color: #ffffff;
    }

    .btn-act.review {
        color: #ffffff;
        background: #e8940a;
    }

    .btn-act.review:hover {
        background: #c77c00;
        color: #ffffff;
    }

    .btn-act.deactivate {
        color: #6c757d;
        background: #ffffff;
        border-color: #dfe5eb;
    }

    .btn-act.deactivate:hover {
        background: #6c757d;
        border-color: #6c757d;
        color: #ffffff;
    }

    .btn-act.activate {
        color: #198754;
        background: #ffffff;
        border-color: rgba(25, 135, 84, 0.35);
    }

    .btn-act.activate:hover {
        background: #198754;
        border-color: #198754;
        color: #ffffff;
    }

    .btn-act.delete {
        width: 32px;
        padding: 0;
        justify-content: center;
        color: #dc3545;
        background: rgba(220, 53, 69, 0.08);
    }

    .btn-act.delete:hover {
        background: #dc3545;
        color: #ffffff;
    }


    /* Empty state */

    .empty-state {
        text-align: center;
        padding: 60px 20px !important;
        color: #8994A5;
    }

    .empty-state i {
        font-size: 40px;
        color: #cdd5dd;
    }

    .empty-state h6 {
        margin-top: 12px;
        color: #4B5A70;
    }

    .empty-state p {
        font-size: 13px;
    }


    /* Pagination */

    .pagination-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 20px;
        border-top: 1px solid #edf0f3;
    }

    .pagination-info {
        color: #8994A5;
        font-size: 12px;
    }

    .pagination {
        margin-bottom: 0;
    }

    .pagination .page-link {
        font-size: 12px;
        color: #2C7C96;
    }

    .pagination .page-item.active .page-link {
        background: #08BBD0;
        border-color: #08BBD0;
        color: #ffffff;
    }


    /* Responsive */

    @media (max-width: 768px) {

        .user-card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .toolbar {
            padding: 14px 16px;
        }

    }

</style>

@endpush

@endsection