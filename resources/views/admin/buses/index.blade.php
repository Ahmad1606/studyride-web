@extends('layouts.admin')

@section('title', 'Manage Bus')

@section('page-title', 'Manage Bus')


@push('styles')
<style>

    /* ==========================================================
       CARD + HEADER
    =========================================================== */

    .bus-card {
        background: #FFFFFF;
        border: 1px solid #E7EBEF;
        border-radius: 18px;
        padding: 28px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
    }

    .bus-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .bus-title {
        margin: 0;
        color: #17253A;
        font-size: 22px;
        font-weight: 700;
    }

    .bus-subtitle {
        margin: 6px 0 0;
        color: #8994A5;
        font-size: 14px;
    }


    /* ==========================================================
       BUTTONS
    =========================================================== */

    .bus-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 42px;
        padding: 0 18px;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .bus-btn i {
        font-size: 16px;
    }

    .bus-btn-primary {
        background: #08BBD0;
        color: #FFFFFF;
    }

    .bus-btn-primary:hover {
        background: #2C7C96;
        color: #FFFFFF;
    }

    .bus-btn-light {
        background: #FFFFFF;
        border: 1px solid #D3D9E2;
        color: #4B5A70;
    }

    .bus-btn-light:hover {
        background: #F5F7F9;
        color: #17253A;
    }

    .bus-btn-danger {
        background: #DC3545;
        color: #FFFFFF;
    }

    .bus-btn-danger:hover {
        background: #B02A37;
        color: #FFFFFF;
    }

    .bus-btn-warning {
        background: #F59E0B;
        color: #FFFFFF;
    }

    .bus-btn-warning:hover {
        background: #D97706;
        color: #FFFFFF;
    }


    /* ==========================================================
       ALERTS
    =========================================================== */

    .bus-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 16px;
        margin-bottom: 18px;
        border-radius: 10px;
        font-size: 14px;
        line-height: 1.5;
    }

    .bus-alert i {
        font-size: 17px;
        margin-top: 1px;
    }

    .bus-alert-success {
        background: #E8F8EF;
        border: 1px solid #C9EFD9;
        color: #147A43;
    }

    .bus-alert-warning {
        background: #FFF7E6;
        border: 1px solid #FBE3B0;
        color: #92590A;
    }

    .bus-alert-error {
        background: #FFF0F0;
        border: 1px solid #F3CCCC;
        color: #A52A2A;
    }


    /* ==========================================================
       SUMMARY CARDS
    =========================================================== */

    .bus-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .bus-summary-card {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px;
        border: 1px solid #E7EBEF;
        border-radius: 14px;
        background: #FFFFFF;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .bus-summary-card:hover {
        border-color: #08BBD0;
        box-shadow: 0 4px 14px rgba(8, 187, 208, 0.10);
    }

    .bus-summary-card.is-selected {
        border-color: #08BBD0;
        background: #F2FCFD;
    }

    .bus-summary-icon {
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 21px;
    }

    .icon-total   { background: #EEF2F6; color: #17253A; }
    .icon-service { background: #D9F8E6; color: #098344; }
    .icon-off     { background: #F0F1F4; color: #4B5A70; }
    .icon-trip    { background: #E3F8FB; color: #0790A0; }

    .bus-summary-value {
        color: #17253A;
        font-size: 24px;
        font-weight: 700;
        line-height: 1.1;
    }

    .bus-summary-label {
        margin-top: 3px;
        color: #8994A5;
        font-size: 13px;
    }


    /* ==========================================================
       TOOLBAR (SEARCH + FILTER)
    =========================================================== */

    .bus-toolbar {
        display: flex;
        gap: 12px;
        margin-bottom: 22px;
    }

    .bus-search {
        position: relative;
        flex: 1;
    }

    .bus-search i {
        position: absolute;
        top: 50%;
        left: 16px;
        transform: translateY(-50%);
        color: #8994A5;
        font-size: 17px;
        pointer-events: none;
    }

    .bus-input {
        width: 100%;
        height: 46px;
        padding: 0 14px;
        border: 1px solid #D3D9E2;
        border-radius: 10px;
        outline: none;
        background: #FFFFFF;
        color: #17253A;
        font-size: 15px;
        transition: all 0.2s ease;
    }

    textarea.bus-input {
        height: auto;
        min-height: 88px;
        padding: 10px 14px;
        resize: vertical;
        line-height: 1.5;
    }

    .bus-search .bus-input {
        padding-left: 44px;
    }

    .bus-input::placeholder {
        color: #A3ACB8;
    }

    .bus-input:focus {
        border-color: #08BBD0;
        box-shadow: 0 0 0 3px rgba(8, 187, 208, 0.10);
    }

    .bus-input.is-invalid {
        border-color: #DC3545;
    }

    .bus-input.bus-readonly {
        background: #F5F7F9;
        color: #4B5A70;
        cursor: not-allowed;
    }

    .bus-filter {
        width: 210px;
        flex-shrink: 0;
    }

    .bus-toolbar .bus-btn {
        height: 46px;
    }


    /* ==========================================================
       TABLE
    =========================================================== */

    .bus-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .bus-table {
        width: 100%;
        border-collapse: collapse;
    }

    .bus-table thead th {
        padding: 0 18px 14px;
        border-bottom: 1px solid #DFE4EA;
        color: #8994A5;
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .bus-table tbody td {
        padding: 16px 18px;
        border-bottom: 1px solid #EDF0F3;
        color: #4B5A70;
        font-size: 15px;
        vertical-align: middle;
        white-space: nowrap;
    }

    .bus-table tbody tr:last-child td {
        border-bottom: none;
    }

    .bus-table tbody tr:hover {
        background: #FAFCFD;
    }

    .bus-plate {
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    .bus-muted {
        color: #8994A5;
    }

    .bus-sub {
        display: block;
        margin-top: 2px;
        color: #8994A5;
        font-size: 13px;
    }

    .bus-row-note {
        display: flex;
        align-items: center;
        gap: 5px;
        max-width: 240px;
        margin-top: 6px;
        color: #92590A;
        font-size: 13px;
        overflow: hidden;
        text-overflow: ellipsis;
    }


    /* ==========================================================
       BADGES
    =========================================================== */

    .bus-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .bus-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    .badge-service { background: #D9F8E6; color: #098344; }
    .badge-off     { background: #F0F1F4; color: #4B5A70; }
    .badge-trip    { background: #E3F8FB; color: #0790A0; }

    .badge-trip .dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #08BBD0;
        animation: busPulse 1.4s ease-in-out infinite;
    }

    @keyframes busPulse {
        0%, 100% { opacity: 1; }
        50%      { opacity: 0.3; }
    }


    /* ==========================================================
       ACTION BUTTONS
    =========================================================== */

    .bus-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .bus-icon-btn {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #17253A;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .bus-icon-btn i {
        font-size: 18px;
    }

    .bus-icon-btn:hover {
        background: #EEF9FB;
        color: #08BBD0;
    }

    .bus-icon-btn.toggle-on {
        color: #08BBD0;
    }

    .bus-icon-btn.toggle-on:hover {
        background: #FFF7E6;
        color: #D97706;
    }

    .bus-icon-btn.toggle-off {
        color: #A3ACB8;
    }

    .bus-icon-btn.btn-delete:hover {
        background: #FFF1F2;
        color: #DC3545;
    }

    .bus-icon-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
        background: transparent;
        color: #8994A5;
    }


    /* ==========================================================
       EMPTY STATE
    =========================================================== */

    .bus-empty {
        padding: 50px 20px !important;
        text-align: center;
        white-space: normal !important;
    }

    .bus-empty-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #EEF9FB;
        color: #08BBD0;
        font-size: 26px;
    }

    .bus-empty-title {
        margin: 0 0 5px;
        color: #17253A;
        font-size: 17px;
        font-weight: 700;
    }

    .bus-empty-text {
        margin: 0;
        color: #8994A5;
        font-size: 14px;
    }


    /* ==========================================================
       PAGINATION (bootstrap-5 view)
    =========================================================== */

    .bus-pagination {
        margin-top: 20px;
        padding-top: 18px;
        border-top: 1px solid #EDF0F3;
    }

    .bus-pagination p {
        margin: 0;
        font-size: 14px !important;
        color: #8994A5 !important;
    }

    .bus-pagination .pagination {
        margin: 0;
        gap: 4px;
    }

    .bus-pagination .page-link {
        min-width: 36px;
        border: 1px solid #DFE4EA;
        border-radius: 8px !important;
        color: #4B5A70;
        font-size: 14px;
        text-align: center;
    }

    .bus-pagination .page-link:hover {
        border-color: #08BBD0;
        color: #08BBD0;
        background: #FFFFFF;
    }

    .bus-pagination .page-item.active .page-link {
        background: #08BBD0;
        border-color: #08BBD0;
        color: #FFFFFF;
    }

    .bus-pagination .page-item.disabled .page-link {
        background: #F5F7F9;
        color: #C0C6CE;
    }


    /* ==========================================================
       MODALS
    =========================================================== */

    .bus-modal-content {
        border: none;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 15px 45px rgba(23, 37, 58, 0.18);
    }

    .bus-modal-header {
        padding: 22px 24px 18px;
        border-bottom: 1px solid #EDF0F3;
    }

    .bus-modal-title {
        margin: 0;
        color: #17253A;
        font-size: 20px;
        font-weight: 700;
    }

    .bus-modal-subtitle {
        margin: 5px 0 0;
        color: #8994A5;
        font-size: 14px;
    }

    .bus-modal-body {
        padding: 24px;
    }

    .bus-modal-footer {
        padding: 16px 24px 20px;
        border-top: 1px solid #EDF0F3;
        gap: 8px;
    }

    .bus-form-group {
        margin-bottom: 18px;
    }

    .bus-form-group:last-child {
        margin-bottom: 0;
    }

    .bus-label {
        display: block;
        margin-bottom: 7px;
        color: #17253A;
        font-size: 14px;
        font-weight: 600;
    }

    .bus-required {
        color: #DC3545;
    }

    .bus-hint {
        display: block;
        margin-top: 6px;
        color: #8994A5;
        font-size: 13px;
    }

    .bus-error {
        margin-top: 6px;
        color: #DC3545;
        font-size: 13px;
    }

    .bus-suffix-wrap {
        position: relative;
    }

    .bus-suffix-wrap .bus-input {
        padding-right: 64px;
    }

    .bus-suffix {
        position: absolute;
        top: 50%;
        right: 14px;
        transform: translateY(-50%);
        color: #8994A5;
        font-size: 14px;
        pointer-events: none;
    }


    /* ----- Details modal ----- */

    .bus-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .bus-info-item {
        padding: 14px 16px;
        border-radius: 12px;
        background: #F5F7F9;
    }

    .bus-info-label {
        color: #8994A5;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .bus-info-value {
        margin-top: 4px;
        color: #17253A;
        font-size: 15px;
        font-weight: 600;
    }

    .bus-trip-box,
    .bus-note-box {
        display: flex;
        gap: 12px;
        padding: 14px 16px;
        margin-bottom: 22px;
        border-radius: 12px;
        font-size: 14px;
        line-height: 1.6;
    }

    .bus-trip-box {
        border: 1px solid #BDEEF4;
        background: #F2FCFD;
        color: #17253A;
    }

    .bus-trip-box i {
        color: #08BBD0;
        font-size: 20px;
    }

    .bus-note-box {
        border: 1px solid #FBE3B0;
        background: #FFF7E6;
        color: #92590A;
    }

    .bus-note-box i {
        font-size: 19px;
    }

    .bus-section-title {
        margin: 0 0 10px;
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
    }

    .bus-mini-table {
        width: 100%;
        border-collapse: collapse;
    }

    .bus-mini-table th {
        padding: 9px 12px;
        background: #F5F7F9;
        color: #8994A5;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .bus-mini-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #EDF0F3;
        color: #4B5A70;
        font-size: 14px;
    }

    .bus-mini-table tr:last-child td {
        border-bottom: none;
    }

    .bus-empty-box {
        padding: 16px;
        border: 1px dashed #D3D9E2;
        border-radius: 12px;
        color: #8994A5;
        font-size: 14px;
        text-align: center;
    }


    /* ----- Confirm modal ----- */

    .bus-confirm-body {
        padding: 30px 28px 22px;
        text-align: center;
    }

    .bus-confirm-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 27px;
    }

    .bus-confirm-icon.variant-primary { background: #E3F8FB; color: #08BBD0; }
    .bus-confirm-icon.variant-warning { background: #FFF7E6; color: #D97706; }
    .bus-confirm-icon.variant-danger  { background: #FFF1F2; color: #DC3545; }

    .bus-confirm-title {
        margin: 0 0 8px;
        color: #17253A;
        font-size: 19px;
        font-weight: 700;
    }

    .bus-confirm-message {
        margin: 0;
        color: #4B5A70;
        font-size: 15px;
        line-height: 1.6;
    }

    .bus-confirm-note {
        display: flex;
        gap: 9px;
        margin-top: 16px;
        padding: 12px 14px;
        border-radius: 10px;
        background: #FFF7E6;
        border: 1px solid #FBE3B0;
        color: #92590A;
        font-size: 14px;
        line-height: 1.5;
        text-align: left;
    }

    .bus-confirm-reason {
        margin-top: 18px;
        text-align: left;
    }


    /* ==========================================================
       RESPONSIVE
    =========================================================== */

    @media (max-width: 1199px) {
        .bus-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .bus-card {
            padding: 20px;
        }

        .bus-header,
        .bus-toolbar {
            flex-direction: column;
            align-items: stretch;
        }

        .bus-filter {
            width: 100%;
        }

        .bus-info-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

</style>
@endpush



@section('content')

<div class="bus-card">


    {{-- ======================================================
         HEADER
    ======================================================= --}}

    <div class="bus-header">

        <div>
            <h2 class="bus-title">Bus Fleet</h2>
            <p class="bus-subtitle">
                Register university buses and choose which ones are in service for the shuttle.
            </p>
        </div>

        <button
            type="button"
            class="bus-btn bus-btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#addBusModal"
        >
            <i class="bi bi-plus-lg"></i>
            Register Bus
        </button>

    </div>



    {{-- ======================================================
         ALERTS
    ======================================================= --}}

    @if(session('success'))
        <div class="bus-alert bus-alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('warning'))
        <div class="bus-alert bus-alert-warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bus-alert bus-alert-error">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif



    {{-- ======================================================
         SUMMARY CARDS (click to filter)
    ======================================================= --}}

    <div class="bus-summary">

        <a
            href="{{ route('buses.index', array_filter(['search' => $search])) }}"
            class="bus-summary-card {{ $status === null ? 'is-selected' : '' }}"
        >
            <div class="bus-summary-icon icon-total">
                <i class="bi bi-bus-front"></i>
            </div>
            <div>
                <div class="bus-summary-value">{{ $summary['total'] }}</div>
                <div class="bus-summary-label">Registered Buses</div>
            </div>
        </a>

        <a
            href="{{ route('buses.index', array_filter(['search' => $search, 'status' => 'in-service'])) }}"
            class="bus-summary-card {{ $status === 'in-service' ? 'is-selected' : '' }}"
        >
            <div class="bus-summary-icon icon-service">
                <i class="bi bi-check2-circle"></i>
            </div>
            <div>
                <div class="bus-summary-value">{{ $summary['inService'] }}</div>
                <div class="bus-summary-label">In Service</div>
            </div>
        </a>

        <a
            href="{{ route('buses.index', array_filter(['search' => $search, 'status' => 'not-in-service'])) }}"
            class="bus-summary-card {{ $status === 'not-in-service' ? 'is-selected' : '' }}"
        >
            <div class="bus-summary-icon icon-off">
                <i class="bi bi-pause-circle"></i>
            </div>
            <div>
                <div class="bus-summary-value">{{ $summary['notInService'] }}</div>
                <div class="bus-summary-label">Not in Service</div>
            </div>
        </a>

        <a
            href="{{ route('buses.index', array_filter(['search' => $search, 'status' => 'on-trip'])) }}"
            class="bus-summary-card {{ $status === 'on-trip' ? 'is-selected' : '' }}"
        >
            <div class="bus-summary-icon icon-trip">
                <i class="bi bi-broadcast"></i>
            </div>
            <div>
                <div class="bus-summary-value">{{ $summary['onTrip'] }}</div>
                <div class="bus-summary-label">On Trip Now</div>
            </div>
        </a>

    </div>



    {{-- ======================================================
         SEARCH + FILTER
    ======================================================= --}}

    <form
        action="{{ route('buses.index') }}"
        method="GET"
        class="bus-toolbar"
    >

        <div class="bus-search">
            <i class="bi bi-search"></i>
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                class="bus-input"
                placeholder="Search by plate number or campus..."
            >
        </div>

        <select
            name="status"
            class="bus-input bus-filter"
            onchange="this.form.submit()"
        >
            <option value="">All statuses</option>
            <option value="in-service" {{ $status === 'in-service' ? 'selected' : '' }}>In Service</option>
            <option value="not-in-service" {{ $status === 'not-in-service' ? 'selected' : '' }}>Not in Service</option>
            <option value="on-trip" {{ $status === 'on-trip' ? 'selected' : '' }}>On Trip Now</option>
        </select>

        <button type="submit" class="bus-btn bus-btn-primary">
            Search
        </button>

        @if($search !== '' || $status !== null)
            <a href="{{ route('buses.index') }}" class="bus-btn bus-btn-light">
                Clear
            </a>
        @endif

    </form>



    {{-- ======================================================
         TABLE
    ======================================================= --}}

    <div class="bus-table-wrap">

        <table class="bus-table">

            <thead>
                <tr>
                    <th>Plate Number</th>
                    <th>Campus</th>
                    <th>Capacity</th>
                    <th>Planned Schedules</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                @forelse($buses as $bus)

                    @php
                        $trip      = $bus->activeOperations->first();
                        $inService = $bus->BusStatus === 'Active';
                    @endphp

                    <tr>

                        {{-- Plate --}}
                        <td>
                            <span class="bus-plate">{{ $bus->BusPlateNo }}</span>
                        </td>

                        {{-- Campus --}}
                        <td>
                            @if($bus->BusCampusLocation)
                                {{ $bus->BusCampusLocation }}
                            @else
                                <span class="bus-muted">—</span>
                            @endif
                        </td>

                        {{-- Capacity --}}
                        <td>
                            {{ $bus->Capacity }} seats
                        </td>

                        {{-- Planned schedules --}}
                        <td>
                            @if($bus->schedules_count > 0)
                                {{ $bus->active_schedules_count }} active
                                <span class="bus-sub">of {{ $bus->schedules_count }} total</span>
                            @else
                                <span class="bus-muted">None</span>
                            @endif
                        </td>

                        {{-- Status (+ note) --}}
                        <td>
                            <div class="bus-badges">

                                @if($inService)
                                    <span class="bus-badge badge-service">In Service</span>
                                @else
                                    <span class="bus-badge badge-off">Not in Service</span>
                                @endif

                                @if($trip)
                                    <span class="bus-badge badge-trip">
                                        <span class="dot"></span>
                                        On Trip
                                    </span>
                                @endif

                            </div>

                            @if(! $inService && $bus->BusNote)
                                <div class="bus-row-note" title="{{ $bus->BusNote }}">
                                    <i class="bi bi-sticky"></i>
                                    <span>{{ \Illuminate\Support\Str::limit($bus->BusNote, 35) }}</span>
                                </div>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td>
                            <div class="bus-actions">

                                {{-- View details --}}
                                <button
                                    type="button"
                                    class="bus-icon-btn"
                                    title="View details"
                                    data-bs-toggle="modal"
                                    data-bs-target="#busDetailsModal{{ $bus->BusID }}"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>


                                {{-- Edit --}}
                                <button
                                    type="button"
                                    class="bus-icon-btn"
                                    title="Edit bus"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editBusModal"
                                    data-bus-id="{{ $bus->BusID }}"
                                    data-bus-plate="{{ $bus->BusPlateNo }}"
                                    data-bus-location="{{ $bus->BusCampusLocation }}"
                                    data-bus-capacity="{{ $bus->Capacity }}"
                                    data-bus-status="{{ $bus->BusStatus }}"
                                    data-bus-note="{{ $bus->BusNote }}"
                                    data-update-url="{{ route('buses.update', $bus->BusID) }}"
                                >
                                    <i class="bi bi-pencil"></i>
                                </button>


                                {{-- In Service / Not in Service --}}
                                @if($inService)

                                    @if($trip)
                                        <span title="On a trip right now. You can change this after the trip ends.">
                                            <button type="button" class="bus-icon-btn" disabled>
                                                <i class="bi bi-toggle-on"></i>
                                            </button>
                                        </span>
                                    @else
                                        <button
                                            type="button"
                                            class="bus-icon-btn toggle-on"
                                            title="Set Not in Service"
                                            data-bs-toggle="modal"
                                            data-bs-target="#busConfirmModal"
                                            data-confirm-url="{{ route('buses.deactivate', $bus->BusID) }}"
                                            data-confirm-method="POST"
                                            data-confirm-variant="warning"
                                            data-confirm-icon="bi-pause-circle"
                                            data-confirm-title="Set {{ $bus->BusPlateNo }} to Not in Service?"
                                            data-confirm-message="This bus will no longer be available for shuttle trips. You can set it back to In Service at any time."
                                            data-confirm-note="{{ $bus->active_schedules_count > 0 ? 'It is still the planned bus on ' . $bus->active_schedules_count . ' active schedule(s). Drivers will need to choose another bus for those trips.' : '' }}"
                                            data-confirm-reason="1"
                                            data-confirm-button="Set Not in Service"
                                        >
                                            <i class="bi bi-toggle-on"></i>
                                        </button>
                                    @endif

                                @else

                                    <button
                                        type="button"
                                        class="bus-icon-btn toggle-off"
                                        title="Set In Service"
                                        data-bs-toggle="modal"
                                        data-bs-target="#busConfirmModal"
                                        data-confirm-url="{{ route('buses.activate', $bus->BusID) }}"
                                        data-confirm-method="POST"
                                        data-confirm-variant="primary"
                                        data-confirm-icon="bi-check2-circle"
                                        data-confirm-title="Set {{ $bus->BusPlateNo }} to In Service?"
                                        data-confirm-message="This bus will be available for drivers to use on shuttle trips. Its Not in Service note will be cleared."
                                        data-confirm-note=""
                                        data-confirm-reason="0"
                                        data-confirm-button="Set In Service"
                                    >
                                        <i class="bi bi-toggle-off"></i>
                                    </button>

                                @endif


                                {{-- Delete --}}
                                @if($bus->trips_count > 0)
                                    <span title="This bus has trip history and cannot be deleted. Set it to Not in Service instead.">
                                        <button type="button" class="bus-icon-btn" disabled>
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        class="bus-icon-btn btn-delete"
                                        title="Delete bus"
                                        data-bs-toggle="modal"
                                        data-bs-target="#busConfirmModal"
                                        data-confirm-url="{{ route('buses.destroy', $bus->BusID) }}"
                                        data-confirm-method="DELETE"
                                        data-confirm-variant="danger"
                                        data-confirm-icon="bi-trash3"
                                        data-confirm-title="Delete {{ $bus->BusPlateNo }}?"
                                        data-confirm-message="This bus will be removed permanently. This cannot be undone."
                                        data-confirm-note="{{ $bus->schedules_count > 0 ? 'It is the planned bus on ' . $bus->schedules_count . ' schedule(s). Those schedules will be kept but will have no planned bus.' : '' }}"
                                        data-confirm-reason="0"
                                        data-confirm-button="Delete Bus"
                                    >
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                @endif

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="bus-empty">

                            <div class="bus-empty-icon">
                                <i class="bi bi-bus-front"></i>
                            </div>

                            <h4 class="bus-empty-title">No buses found</h4>

                            <p class="bus-empty-text">
                                @if($search !== '' || $status !== null)
                                    No buses match your search or filter.
                                @else
                                    No buses have been registered yet.
                                @endif
                            </p>

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>



    {{-- ======================================================
         PAGINATION
    ======================================================= --}}

    @if($buses->hasPages())
        <div class="bus-pagination">
            {{ $buses->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>



{{-- ==========================================================
     DETAILS MODALS (one per bus on this page)
=========================================================== --}}

@foreach($buses as $bus)

    @php
        $trip      = $bus->activeOperations->first();
        $inService = $bus->BusStatus === 'Active';
    @endphp

    <div
        class="modal fade"
        id="busDetailsModal{{ $bus->BusID }}"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bus-modal-content">

                <div class="modal-header bus-modal-header">
                    <div>
                        <h5 class="bus-modal-title">{{ $bus->BusPlateNo }}</h5>
                        <p class="bus-modal-subtitle">
                            {{ $bus->BusCampusLocation ?: 'No campus set' }}
                        </p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body bus-modal-body">

                    {{-- Not in Service note --}}
                    @if(! $inService)
                        <div class="bus-note-box">
                            <i class="bi bi-sticky-fill"></i>
                            <div>
                                <strong>Not in Service:</strong>
                                {{ $bus->BusNote ?: 'No reason recorded.' }}
                            </div>
                        </div>
                    @endif


                    {{-- Info --}}
                    <div class="bus-info-grid">

                        <div class="bus-info-item">
                            <div class="bus-info-label">Status</div>
                            <div class="bus-info-value">
                                @if($inService)
                                    <span class="bus-badge badge-service">In Service</span>
                                @else
                                    <span class="bus-badge badge-off">Not in Service</span>
                                @endif
                            </div>
                        </div>

                        <div class="bus-info-item">
                            <div class="bus-info-label">Capacity</div>
                            <div class="bus-info-value">{{ $bus->Capacity }} seats</div>
                        </div>

                        <div class="bus-info-item">
                            <div class="bus-info-label">Campus</div>
                            <div class="bus-info-value">{{ $bus->BusCampusLocation ?: '—' }}</div>
                        </div>

                        <div class="bus-info-item">
                            <div class="bus-info-label">Trips Run</div>
                            <div class="bus-info-value">{{ $bus->trips_count }}</div>
                        </div>

                        <div class="bus-info-item">
                            <div class="bus-info-label">Last Used</div>
                            <div class="bus-info-value">
                                {{ $bus->last_trip_at ? \Carbon\Carbon::parse($bus->last_trip_at)->format('d M Y, g:i A') : 'Never used' }}
                            </div>
                        </div>

                        <div class="bus-info-item">
                            <div class="bus-info-label">Registered</div>
                            <div class="bus-info-value">{{ $bus->created_at?->format('d M Y') ?? '—' }}</div>
                        </div>

                    </div>


                    {{-- Current trip --}}
                    @if($trip)
                        <div class="bus-trip-box">
                            <i class="bi bi-broadcast"></i>
                            <div>
                                <strong>On trip now:</strong>
                                {{ $trip->schedule?->ScheduleName ?? 'Schedule removed' }}
                                <br>
                                Driver: {{ $trip->driver?->UserName ?? 'Unknown' }}
                                · Started {{ $trip->StartTime?->format('g:i A') ?? '—' }}
                                · {{ $trip->passengers_count }} / {{ $bus->Capacity }} on board
                            </div>
                        </div>
                    @endif


                    {{-- Planned schedules --}}
                    <h6 class="bus-section-title">Planned on these schedules</h6>

                    @if($bus->schedules->isEmpty())

                        <div class="bus-empty-box">
                            This bus is not the planned bus on any schedule.
                            Drivers can still choose it when starting a trip while it is In Service.
                        </div>

                    @else

                        <div class="bus-table-wrap">
                            <table class="bus-mini-table">
                                <thead>
                                    <tr>
                                        <th>Schedule</th>
                                        <th>Day</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bus->schedules as $schedule)
                                        <tr>
                                            <td>{{ $schedule->ScheduleName }}</td>
                                            <td>{{ $schedule->Day }}</td>
                                            <td>
                                                {{ $schedule->StartTime?->format('g:i A') }}
                                                –
                                                {{ $schedule->EndTime?->format('g:i A') }}
                                            </td>
                                            <td>
                                                @if($schedule->Status === 'Active')
                                                    <span class="bus-badge badge-service">Active</span>
                                                @else
                                                    <span class="bus-badge badge-off">{{ $schedule->Status }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @endif

                </div>

                <div class="modal-footer bus-modal-footer">
                    <button type="button" class="bus-btn bus-btn-light" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>

            </div>
        </div>
    </div>

@endforeach



{{-- ==========================================================
     REGISTER BUS MODAL
=========================================================== --}}

@php
    $addOld = old('form_type') === 'add';
@endphp

<div
    class="modal fade"
    id="addBusModal"
    tabindex="-1"
    aria-labelledby="addBusModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bus-modal-content">

            <div class="modal-header bus-modal-header">
                <div>
                    <h5 class="bus-modal-title" id="addBusModalLabel">Register Bus</h5>
                    <p class="bus-modal-subtitle">Add a university bus to the fleet.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('buses.store') }}" method="POST">

                @csrf
                <input type="hidden" name="form_type" value="add">

                <div class="modal-body bus-modal-body">

                    {{-- Plate --}}
                    <div class="bus-form-group">
                        <label for="addBusPlateNo" class="bus-label">
                            Plate Number <span class="bus-required">*</span>
                        </label>

                        <input
                            type="text"
                            id="addBusPlateNo"
                            name="BusPlateNo"
                            class="bus-input {{ $errors->addBus->has('BusPlateNo') ? 'is-invalid' : '' }}"
                            value="{{ $addOld ? old('BusPlateNo') : '' }}"
                            placeholder="e.g. PAH 1234"
                            maxlength="20"
                            style="text-transform: uppercase;"
                            required
                        >

                        <small class="bus-hint">Saved in capital letters. The plate number cannot be changed later.</small>

                        @error('BusPlateNo', 'addBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Campus --}}
                    <div class="bus-form-group">
                        <label for="addBusCampusLocation" class="bus-label">
                            Campus <span class="bus-required">*</span>
                        </label>

                        <select
                            id="addBusCampusLocation"
                            name="BusCampusLocation"
                            class="bus-input {{ $errors->addBus->has('BusCampusLocation') ? 'is-invalid' : '' }}"
                            required
                        >
                            <option value="" disabled {{ $addOld && old('BusCampusLocation') ? '' : 'selected' }}>
                                Select campus
                            </option>

                            @foreach($campuses as $campus)
                                <option
                                    value="{{ $campus }}"
                                    {{ $addOld && old('BusCampusLocation') === $campus ? 'selected' : '' }}
                                >
                                    {{ $campus }}
                                </option>
                            @endforeach
                        </select>

                        @error('BusCampusLocation', 'addBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Capacity --}}
                    <div class="bus-form-group">
                        <label for="addCapacity" class="bus-label">
                            Capacity <span class="bus-required">*</span>
                        </label>

                        <div class="bus-suffix-wrap">
                            <input
                                type="number"
                                id="addCapacity"
                                name="Capacity"
                                class="bus-input {{ $errors->addBus->has('Capacity') ? 'is-invalid' : '' }}"
                                value="{{ $addOld ? old('Capacity') : '' }}"
                                placeholder="e.g. 40"
                                min="1"
                                max="100"
                                required
                            >
                            <span class="bus-suffix">seats</span>
                        </div>

                        @error('Capacity', 'addBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Status --}}
                    <div class="bus-form-group">
                        <label for="addBusStatus" class="bus-label">
                            Status <span class="bus-required">*</span>
                        </label>

                        <select
                            id="addBusStatus"
                            name="BusStatus"
                            class="bus-input {{ $errors->addBus->has('BusStatus') ? 'is-invalid' : '' }}"
                            required
                        >
                            <option value="Active" {{ ($addOld ? old('BusStatus', 'Active') : 'Active') === 'Active' ? 'selected' : '' }}>
                                In Service (used for shuttle trips)
                            </option>
                            <option value="Inactive" {{ ($addOld && old('BusStatus') === 'Inactive') ? 'selected' : '' }}>
                                Not in Service (registered only)
                            </option>
                        </select>

                        @error('BusStatus', 'addBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Note (only when Not in Service) --}}
                    <div class="bus-form-group d-none" id="addNoteGroup">
                        <label for="addBusNote" class="bus-label">
                            Reason for Not in Service <span class="bus-required">*</span>
                        </label>

                        <textarea
                            id="addBusNote"
                            name="BusNote"
                            class="bus-input {{ $errors->addBus->has('BusNote') ? 'is-invalid' : '' }}"
                            maxlength="255"
                            rows="3"
                            placeholder="e.g. Spare bus, under repair until 15 Nov..."
                        >{{ $addOld ? old('BusNote') : '' }}</textarea>

                        @error('BusNote', 'addBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="modal-footer bus-modal-footer">
                    <button type="button" class="bus-btn bus-btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="bus-btn bus-btn-primary">
                        <i class="bi bi-check-lg"></i>
                        Register Bus
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>



{{-- ==========================================================
     EDIT BUS MODAL
=========================================================== --}}

<div
    class="modal fade"
    id="editBusModal"
    tabindex="-1"
    aria-labelledby="editBusModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bus-modal-content">

            <div class="modal-header bus-modal-header">
                <div>
                    <h5 class="bus-modal-title" id="editBusModalLabel">Edit Bus</h5>
                    <p class="bus-modal-subtitle">Update the campus, capacity or note.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="editBusForm" method="POST">

                @csrf
                @method('PUT')

                <input type="hidden" name="edit_bus_id" id="editBusId" value="{{ old('edit_bus_id') }}">
                <input type="hidden" name="edit_bus_plate" id="editBusPlateHidden" value="{{ old('edit_bus_plate') }}">
                <input type="hidden" name="edit_bus_status" id="editBusStatusHidden" value="{{ old('edit_bus_status') }}">

                <div class="modal-body bus-modal-body">

                    {{-- Plate (read only) --}}
                    <div class="bus-form-group">
                        <label for="editBusPlateNo" class="bus-label">Plate Number</label>

                        <input
                            type="text"
                            id="editBusPlateNo"
                            class="bus-input bus-readonly"
                            readonly
                        >

                        <small class="bus-hint">
                            The plate number cannot be changed. Use the toggle button in the table to change the status.
                        </small>
                    </div>

                    {{-- Campus --}}
                    <div class="bus-form-group">
                        <label for="editBusCampusLocation" class="bus-label">
                            Campus <span class="bus-required">*</span>
                        </label>

                        <select
                            id="editBusCampusLocation"
                            name="BusCampusLocation"
                            class="bus-input {{ $errors->editBus->has('BusCampusLocation') ? 'is-invalid' : '' }}"
                            required
                        >
                            <option value="" disabled>Select campus</option>

                            @foreach($campuses as $campus)
                                <option value="{{ $campus }}">{{ $campus }}</option>
                            @endforeach
                        </select>

                        @error('BusCampusLocation', 'editBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Capacity --}}
                    <div class="bus-form-group">
                        <label for="editCapacity" class="bus-label">
                            Capacity <span class="bus-required">*</span>
                        </label>

                        <div class="bus-suffix-wrap">
                            <input
                                type="number"
                                id="editCapacity"
                                name="Capacity"
                                class="bus-input {{ $errors->editBus->has('Capacity') ? 'is-invalid' : '' }}"
                                placeholder="e.g. 40"
                                min="1"
                                max="100"
                                required
                            >
                            <span class="bus-suffix">seats</span>
                        </div>

                        @error('Capacity', 'editBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Note (only when Not in Service) --}}
                    <div class="bus-form-group d-none" id="editNoteGroup">
                        <label for="editBusNote" class="bus-label">
                            Reason for Not in Service <span class="bus-required">*</span>
                        </label>

                        <textarea
                            id="editBusNote"
                            name="BusNote"
                            class="bus-input {{ $errors->editBus->has('BusNote') ? 'is-invalid' : '' }}"
                            maxlength="255"
                            rows="3"
                            placeholder="e.g. Under repair until 15 Nov..."
                        ></textarea>

                        @error('BusNote', 'editBus')
                            <div class="bus-error">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="modal-footer bus-modal-footer">
                    <button type="button" class="bus-btn bus-btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="bus-btn bus-btn-primary">
                        <i class="bi bi-check-lg"></i>
                        Save Changes
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>



{{-- ==========================================================
     CONFIRM MODAL (activate / deactivate / delete)
=========================================================== --}}

<div
    class="modal fade"
    id="busConfirmModal"
    tabindex="-1"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bus-modal-content">

            <form id="busConfirmForm" method="POST">

                @csrf
                <input type="hidden" name="_method" id="busConfirmMethod" value="POST">

                <div class="modal-body bus-confirm-body">

                    <div class="bus-confirm-icon variant-primary" id="busConfirmIcon">
                        <i class="bi bi-question-circle"></i>
                    </div>

                    <h5 class="bus-confirm-title" id="busConfirmTitle"></h5>

                    <p class="bus-confirm-message" id="busConfirmMessage"></p>

                    <div class="bus-confirm-note d-none" id="busConfirmNote">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span id="busConfirmNoteText"></span>
                    </div>

                    {{-- Reason (only for Not in Service) --}}
                    <div class="bus-confirm-reason d-none" id="busConfirmReason">
                        <label for="busConfirmReasonInput" class="bus-label">
                            Reason <span class="bus-required">*</span>
                        </label>

                        <textarea
                            id="busConfirmReasonInput"
                            name="BusNote"
                            class="bus-input"
                            maxlength="255"
                            rows="3"
                            placeholder="e.g. Under repair until 15 Nov, spare bus..."
                            disabled
                        ></textarea>

                        <small class="bus-hint">Shown to admins in the bus list and details.</small>
                    </div>

                </div>

                <div class="modal-footer bus-modal-footer justify-content-center">
                    <button type="button" class="bus-btn bus-btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="bus-btn bus-btn-primary" id="busConfirmButton">
                        Confirm
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

@endsection



@push('scripts')
<script>

    document.addEventListener('DOMContentLoaded', function () {


        /* ======================================================
           REGISTER MODAL: show note only for Not in Service
        ======================================================= */

        const addStatus    = document.getElementById('addBusStatus');
        const addNoteGroup = document.getElementById('addNoteGroup');
        const addNote      = document.getElementById('addBusNote');

        function syncAddNote() {
            const notInService = addStatus.value === 'Inactive';

            addNoteGroup.classList.toggle('d-none', !notInService);
            addNote.disabled = !notInService;
            addNote.required = notInService;
        }

        addStatus.addEventListener('change', syncAddNote);
        syncAddNote();


        /* ======================================================
           EDIT MODAL
        ======================================================= */

        const editModalEl      = document.getElementById('editBusModal');
        const editForm         = document.getElementById('editBusForm');
        const editId           = document.getElementById('editBusId');
        const editPlateHidden  = document.getElementById('editBusPlateHidden');
        const editStatusHidden = document.getElementById('editBusStatusHidden');
        const editPlate        = document.getElementById('editBusPlateNo');
        const editLocation     = document.getElementById('editBusCampusLocation');
        const editCapacity     = document.getElementById('editCapacity');
        const editNoteGroup    = document.getElementById('editNoteGroup');
        const editNote         = document.getElementById('editBusNote');

        const updateUrlTemplate = @json(route('buses.update', '__ID__'));

        function fillEditForm(data) {
            editForm.action        = data.updateUrl || updateUrlTemplate.replace('__ID__', data.busId);
            editId.value           = data.busId || '';
            editPlateHidden.value  = data.busPlate || '';
            editStatusHidden.value = data.busStatus || '';
            editPlate.value        = data.busPlate || '';
            editLocation.value     = data.busLocation || '';
            editCapacity.value     = data.busCapacity || '';
            editNote.value         = data.busNote || '';

            const notInService = data.busStatus === 'Inactive';

            editNoteGroup.classList.toggle('d-none', !notInService);
            editNote.disabled = !notInService;
            editNote.required = notInService;
        }

        editModalEl.addEventListener('show.bs.modal', function (event) {
            if (event.relatedTarget) {
                fillEditForm(event.relatedTarget.dataset);

                // Clear old error styles when opening a fresh edit
                editModalEl.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                editModalEl.querySelectorAll('.bus-error').forEach(el => el.remove());
            }
        });


        /* ======================================================
           CONFIRM MODAL
        ======================================================= */

        const confirmModalEl  = document.getElementById('busConfirmModal');
        const reasonBox       = document.getElementById('busConfirmReason');
        const reasonInput     = document.getElementById('busConfirmReasonInput');

        confirmModalEl.addEventListener('show.bs.modal', function (event) {

            const button = event.relatedTarget;

            if (!button) {
                return;
            }

            const data    = button.dataset;
            const variant = data.confirmVariant || 'primary';

            document.getElementById('busConfirmForm').action  = data.confirmUrl;
            document.getElementById('busConfirmMethod').value = data.confirmMethod || 'POST';

            const icon = document.getElementById('busConfirmIcon');
            icon.className = 'bus-confirm-icon variant-' + variant;
            icon.innerHTML = '<i class="bi ' + (data.confirmIcon || 'bi-question-circle') + '"></i>';

            document.getElementById('busConfirmTitle').textContent   = data.confirmTitle || 'Are you sure?';
            document.getElementById('busConfirmMessage').textContent = data.confirmMessage || '';

            const note = document.getElementById('busConfirmNote');

            if (data.confirmNote) {
                document.getElementById('busConfirmNoteText').textContent = data.confirmNote;
                note.classList.remove('d-none');
            } else {
                note.classList.add('d-none');
            }

            // Reason box only for Not in Service
            const needsReason = data.confirmReason === '1';

            reasonBox.classList.toggle('d-none', !needsReason);
            reasonInput.value    = '';
            reasonInput.disabled = !needsReason;
            reasonInput.required = needsReason;

            const submit = document.getElementById('busConfirmButton');
            submit.className   = 'bus-btn bus-btn-' + variant;
            submit.textContent = data.confirmButton || 'Confirm';
        });

        confirmModalEl.addEventListener('shown.bs.modal', function () {
            if (!reasonInput.disabled) {
                reasonInput.focus();
            }
        });


        /* ======================================================
           REOPEN THE RIGHT MODAL AFTER A VALIDATION ERROR
        ======================================================= */

        @if($errors->addBus->any())

            bootstrap.Modal.getOrCreateInstance(
                document.getElementById('addBusModal')
            ).show();

        @endif


        @if($errors->editBus->any())

            fillEditForm({
                busId:       @json(old('edit_bus_id')),
                busPlate:    @json(old('edit_bus_plate')),
                busStatus:   @json(old('edit_bus_status')),
                busLocation: @json(old('BusCampusLocation')),
                busCapacity: @json(old('Capacity')),
                busNote:     @json(old('BusNote')),
            });

            bootstrap.Modal.getOrCreateInstance(editModalEl).show();

        @endif

    });

</script>
@endpush