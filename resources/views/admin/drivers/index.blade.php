@extends('layouts.admin')

@section('title', 'Manage Bus Driver')

@section('page-title', 'Manage Bus Driver')


@push('styles')
<style>
    /* ===== Card, header, buttons ===== */
    .sr-card { background:#FFFFFF; border:1px solid #E7EBEF; border-radius:18px; padding:28px; box-shadow:0 4px 16px rgba(23,37,58,.04); }
    .sr-header { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:22px; }
    .sr-header h4 { margin:0; color:#17253A; font-size:21px; font-weight:700; }
    .sr-header p { margin:6px 0 0; color:#8994A5; font-size:14px; }
    .sr-alert { border:none; border-radius:12px; font-size:14px; }

    .btn-sr { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 20px; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; border:1px solid transparent; transition:.2s ease; white-space:nowrap; }
    .btn-sr-primary { background:#08BBD0; color:#FFFFFF; }
    .btn-sr-primary:hover { background:#2C7C96; color:#FFFFFF; }
    .btn-sr-primary:disabled { background:#B8C2CC; cursor:not-allowed; }
    .btn-sr-light { background:#FFFFFF; color:#4B5A70; border-color:#DCE2E8; }
    .btn-sr-light:hover { background:#F5F7F9; color:#17253A; }
    .btn-sr-danger { background:#D9534F; color:#FFFFFF; }
    .btn-sr-danger:hover { background:#B94440; color:#FFFFFF; }
    .btn-sr-sm { padding:7px 12px; font-size:13px; border-radius:8px; }

    /* ===== Summary cards ===== */
    .sum-grid { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:14px; margin-bottom:22px; }
    .sum-card { display:flex; align-items:center; gap:14px; padding:16px 18px; border:1px solid #E7EBEF; border-radius:14px; background:#FFFFFF; text-decoration:none; transition:.2s ease; }
    .sum-card:hover { border-color:#A9E6ED; }
    .sum-card.is-current { border-color:#08BBD0; background:#F2FCFD; box-shadow:0 0 0 3px rgba(8,187,208,.10); }
    .sum-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
    .sum-label { color:#8994A5; font-size:13px; font-weight:600; }
    .sum-value { color:#17253A; font-size:23px; font-weight:700; line-height:1.2; }
    .ic-blue { background:#E8F5F8; color:#2C7C96; }
    .ic-cyan { background:#E7F8FA; color:#08BBD0; }
    .ic-grey { background:#F0F2F5; color:#6D7785; }
    .ic-green { background:#E8F7EE; color:#1E9E5A; }
    .ic-amber { background:#FFF6E5; color:#C98A06; }

    /* ===== Filters ===== */
    .sr-filters { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
    .sr-filters .search-box { position:relative; flex:1 1 300px; }
    .sr-filters .search-box i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#8994A5; }
    .sr-filters .search-box input { padding-left:40px; min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; }
    .result-note { color:#8994A5; font-size:13.5px; margin-bottom:12px; }

    /* ===== Table ===== */
    .sr-table-wrap { overflow-x:auto; }
    .sr-table { width:100%; border-collapse:separate; border-spacing:0; }
    .sr-table thead th { padding:14px 16px; background:#F5F7F9; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; border-bottom:1px solid #E7EBEF; white-space:nowrap; }
    .sr-table thead th:first-child { border-top-left-radius:10px; }
    .sr-table thead th:last-child { border-top-right-radius:10px; }
    .sr-table tbody td { padding:16px; color:#4B5A70; font-size:14.5px; border-bottom:1px solid #EEF1F4; vertical-align:middle; }
    .sr-table tbody tr:last-child td { border-bottom:none; }
    .sr-table tbody tr:hover { background:#FAFCFD; }
    .drv-name { color:#17253A; font-weight:700; font-size:15px; }
    .drv-sub { color:#8994A5; font-size:13px; margin-top:2px; }
    .num-strong { color:#17253A; font-weight:700; }
    .muted { color:#8994A5; }
    .star { color:#F5A623; }

    /* ===== Badges ===== */
    .badge-sr { display:inline-flex; align-items:center; gap:6px; padding:6px 11px; border-radius:20px; font-size:13px; font-weight:600; white-space:nowrap; }
    .badge-sr .dot { width:7px; height:7px; border-radius:50%; background:currentColor; }
    .b-active { background:#E7F8FA; color:#087F8E; }
    .b-inactive { background:#F0F2F5; color:#6D7785; }
    .b-ontrip { background:#E8F7EE; color:#1E9E5A; }
    .b-none { background:#FFF6E5; color:#A8730A; }
    .b-today { background:#E8F5F8; color:#2C7C96; padding:3px 9px; font-size:12px; }
    .status-stack { display:flex; flex-direction:column; align-items:flex-start; gap:6px; }
    .plate { display:inline-block; padding:3px 9px; border-radius:7px; background:#17253A; color:#FFFFFF; font-size:13px; font-weight:700; letter-spacing:.6px; white-space:nowrap; }

    /* ===== Action buttons ===== */
    .action-buttons { display:flex; align-items:center; gap:7px; }
    .action-btn { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border-radius:9px; border:1px solid #E7EBEF; background:#FFFFFF; font-size:16px; transition:.2s ease; }
    .act-view { color:#2C7C96; }
    .act-view:hover { background:#E8F5F8; border-color:#B9E7ED; }
    .act-assign { color:#08A9BC; }
    .act-assign:hover { background:#E8F9FB; border-color:#A9E6ED; }
    .act-edit { color:#4B5A70; }
    .act-edit:hover { background:#F5F7F9; }
    .act-off { color:#C98A06; }
    .act-off:hover { background:#FFF6E5; border-color:#F3D9A4; }
    .act-on { color:#1E9E5A; }
    .act-on:hover { background:#E8F7EE; border-color:#BFE6CF; }
    .act-delete { color:#D9534F; }
    .act-delete:hover { background:#FFF0F0; border-color:#F2C1C1; }

    .empty-state { padding:56px 20px; text-align:center; color:#8994A5; }
    .empty-state i { display:block; margin-bottom:12px; font-size:44px; color:#C8D0D9; }
    .empty-state h5 { margin-bottom:6px; color:#4B5A70; font-size:16px; font-weight:600; }
    .empty-state p { margin:0; font-size:14px; }

    /* ===== Modals ===== */
    .sr-modal { border:none; border-radius:18px; }
    .sr-modal .modal-header { padding:22px 26px 16px; border-bottom:1px solid #E7EBEF; align-items:flex-start; }
    .sr-modal .modal-title { color:#17253A; font-size:19px; font-weight:700; }
    .sr-modal .modal-sub { margin:5px 0 0; color:#8994A5; font-size:13.5px; }
    .sr-modal .modal-body { padding:22px 26px; }
    .sr-modal .modal-footer { padding:16px 26px 22px; border-top:1px solid #E7EBEF; gap:10px; }
    .sr-modal .form-label { color:#4B5A70; font-size:13.5px; font-weight:600; margin-bottom:7px; }
    .sr-modal .form-control { min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; color:#4B5A70; }
    .sr-modal .form-control:focus { border-color:#08BBD0; box-shadow:0 0 0 3px rgba(8,187,208,.12); }
    .required { color:#D9534F; }
    .form-error { margin-top:6px; color:#D9534F; font-size:13px; }
    .form-help { margin-top:6px; color:#8994A5; font-size:12.5px; }
    .notice { padding:12px 14px; border-radius:10px; font-size:13.5px; margin-bottom:14px; }
    .notice-info { background:#F2FCFD; color:#2C7C96; }
    .notice-warn { background:#FFF8EC; color:#8A5D05; }
    .notice-danger { background:#FFF0F0; color:#A33A36; }
    .notice-ok { background:#F4FBF7; color:#1E7A48; border:1px solid #CDEFD9; }
    .pw-box { margin-top:6px; padding:16px; background:#F8FAFB; border:1px solid #EDF0F4; border-radius:12px; }
    .pw-box h6 { color:#17253A; font-size:14.5px; font-weight:700; margin:0 0 4px; }
    .pw-wrap { position:relative; }
    .pw-wrap .form-control { padding-right:44px; }
    .pw-toggle { position:absolute; right:8px; top:50%; transform:translateY(-50%); border:none; background:none; color:#8994A5; padding:6px; }
    .pw-toggle:hover { color:#08BBD0; }

    /* Scrollable modals whose header/body/footer are wrapped in a <form> */
    .modal-dialog-scrollable .modal-content > form { display:flex; flex-direction:column; min-height:0; max-height:100%; overflow:hidden; }
    .modal-dialog-scrollable .modal-content > form > .modal-body { overflow-y:auto; }

    /* ===== Details ===== */
    .dt-grid { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:12px; }
    .dt-item { padding:14px 16px; border:1px solid #E7EBEF; border-radius:12px; background:#FAFCFD; }
    .dt-label { margin-bottom:6px; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; }
    .dt-value { color:#17253A; font-size:15px; font-weight:600; word-break:break-word; }
    .dt-section { margin-top:22px; }
    .dt-section-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
    .dt-section-head h6 { color:#17253A; font-size:15.5px; font-weight:700; margin:0; }
    .day-head { color:#2C7C96; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; margin:14px 0 8px; }
    .asg-item { display:flex; align-items:center; gap:12px; padding:11px 14px; border:1px solid #E7EBEF; border-radius:12px; margin-bottom:8px; }
    .asg-time { color:#17253A; font-weight:700; font-size:14.5px; white-space:nowrap; min-width:110px; }
    .asg-main { flex:1; min-width:0; }
    .asg-route { color:#4B5A70; font-size:14px; }
    .asg-route .arrow { color:#08BBD0; margin:0 4px; }
    .asg-meta { color:#8994A5; font-size:13px; margin-top:2px; }
    .asg-remove { width:34px; height:34px; border-radius:8px; border:1px solid #F2C1C1; background:#FFF0F0; color:#D9534F; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; }
    .asg-remove:hover { background:#D9534F; color:#FFFFFF; }
    .empty-box { padding:22px; text-align:center; color:#8994A5; border:1px dashed #DCE2E8; border-radius:12px; font-size:14px; }

    /* ===== Assign many ===== */
    .as-tools { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
    .as-tools .form-control { flex:1 1 240px; min-height:42px !important; }
    .as-list { border:1px solid #E7EBEF; border-radius:12px; }
    .as-day { display:flex; justify-content:space-between; align-items:center; padding:10px 14px; background:#F5F7F9; border-bottom:1px solid #E7EBEF; color:#17253A; font-weight:700; font-size:14px; position:sticky; top:0; z-index:1; }
    .as-day-btn { border:none; background:none; color:#08A9BC; font-size:13px; font-weight:600; }
    .as-row { display:flex; align-items:flex-start; gap:12px; padding:11px 14px; border-bottom:1px solid #EEF1F4; cursor:pointer; margin:0; }
    .as-row:hover { background:#FAFCFD; }
    .as-row.is-mine { background:#F2FCFD; cursor:default; }
    .as-row input { width:18px; height:18px; margin-top:3px; accent-color:#08BBD0; flex-shrink:0; }
    .as-label { color:#17253A; font-weight:700; font-size:14.5px; margin-right:6px; }
    .as-sub { color:#8994A5; font-size:13px; }
    .as-note { font-size:12.5px; font-weight:600; margin-top:3px; }
    .as-note.ok { color:#087F8E; }
    .as-note.warn { color:#A8730A; }
    .as-count { color:#4B5A70; font-size:14px; font-weight:600; margin-right:auto; }

    @media (max-width: 1199px) { .sum-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    @media (max-width: 767px) {
        .sr-card { padding:20px; }
        .sr-header { flex-direction:column; align-items:flex-start; }
        .sum-grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
        .dt-grid { grid-template-columns:1fr; }
        .asg-item { flex-wrap:wrap; }
    }
</style>
@endpush


@section('content')

@php
    
    $cards = [
        'all' => ['label' => 'All Drivers', 'icon' => 'bi-people', 'tone' => 'ic-blue'],
        'active' => ['label' => 'Active', 'icon' => 'bi-check-circle', 'tone' => 'ic-cyan'],
        'inactive' => ['label' => 'Inactive', 'icon' => 'bi-pause-circle', 'tone' => 'ic-grey'],
        'ontrip' => ['label' => 'On Trip Now', 'icon' => 'bi-broadcast', 'tone' => 'ic-green'],
        'unassigned' => ['label' => 'No Assignment', 'icon' => 'bi-calendar-x', 'tone' => 'ic-amber'],
    ];

    $flashStyles = [
        'success' => ['alert-success', 'bi-check-circle-fill'],
        'warning' => ['alert-warning', 'bi-exclamation-triangle-fill'],
        'error' => ['alert-danger', 'bi-x-circle-fill'],
    ];
@endphp

<div class="container-fluid px-0">

    {{-- Flash messages --}}
    @foreach ($flashStyles as $key => $style)
        @if (session($key))
            <div class="alert {{ $style[0] }} sr-alert alert-dismissible fade show" role="alert">
                <i class="bi {{ $style[1] }} me-2"></i>{{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="alert alert-danger sr-alert alert-dismissible fade show" role="alert">
            <i class="bi bi-x-circle-fill me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif


    <div class="sr-card">

        <div class="sr-header">
            <div>
                <h4>Bus Driver Management</h4>
                <p>Assigned schedules are the plan. Any active driver can still cover any active schedule running today.</p>
            </div>

            <a href="{{ route('users.index') }}" class="btn-sr btn-sr-light">
                <i class="bi bi-person-plus"></i> New drivers: Manage Users
            </a>
        </div>

        {{-- Summary cards (also filters) --}}
        <div class="sum-grid">
            @foreach ($cards as $key => $card)
                <a
                    href="{{ route('drivers.index', array_filter(['q' => $search, 'filter' => $key === 'all' ? null : $key])) }}"
                    class="sum-card {{ $filter === $key ? 'is-current' : '' }}"
                >
                    <div class="sum-icon {{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                    <div>
                        <div class="sum-label">{{ $card['label'] }}</div>
                        <div class="sum-value">{{ $summary[$key] }}</div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('drivers.index') }}" class="sr-filters">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif

            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Search driver name, email or phone">
            </div>

            <button type="submit" class="btn-sr btn-sr-primary"><i class="bi bi-funnel"></i> Search</button>

            @if ($search !== '' || $filter !== 'all')
                <a href="{{ route('drivers.index') }}" class="btn-sr btn-sr-light">Reset</a>
            @endif
        </form>

        @if ($drivers->count() > 0)

            <div class="result-note">
                Showing {{ $drivers->firstItem() }}–{{ $drivers->lastItem() }} of {{ $drivers->total() }} driver(s)
            </div>

            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>Contact</th>
                            <th>Assigned</th>
                            <th>Trips Driven</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($drivers as $driver)
                            @php $info = $driverData[$driver->UserID]; @endphp
                            <tr>
                                <td>
                                    <div class="drv-name">{{ $driver->UserName }}</div>
                                    <div class="drv-sub">{{ $driver->UserEmail }}</div>
                                </td>

                                <td>{{ $driver->UserContact ?: '-' }}</td>

                                <td>
                                    @if ($driver->assigned_count > 0)
                                        <span class="num-strong">{{ $driver->assigned_count }}</span>
                                        {{ Str::plural('schedule', $driver->assigned_count) }}
                                        @if ($driver->today_count > 0)
                                            <div class="mt-1"><span class="badge-sr b-today">{{ $driver->today_count }} today</span></div>
                                        @endif
                                    @else
                                        <span class="badge-sr b-none"><i class="bi bi-calendar-x"></i> No assignment</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="num-strong">{{ $driver->trips_count }}</span>
                                    @if ($info['rating'] !== null)
                                        <div class="drv-sub"><i class="bi bi-star-fill star"></i> {{ number_format($info['rating'], 1) }} ({{ $info['ratingCount'] }})</div>
                                    @endif
                                </td>

                                <td>
                                    <div class="status-stack">
                                        @if ($info['status'] === 'Active')
                                            <span class="badge-sr b-active"><span class="dot"></span>Active</span>
                                        @else
                                            <span class="badge-sr b-inactive"><span class="dot"></span>Inactive</span>
                                        @endif

                                        @if ($info['currentTrip'])
                                            <span class="badge-sr b-ontrip"><i class="bi bi-broadcast"></i> On Trip · {{ $info['currentTrip']['bus'] }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="action-btn act-view" title="View details" data-action="details" data-id="{{ $driver->UserID }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="action-btn act-assign" title="Assign schedules" data-action="assign" data-id="{{ $driver->UserID }}">
                                            <i class="bi bi-calendar-plus"></i>
                                        </button>
                                        
                                        @if ($info['status'] === 'Active')
                                            <button type="button" class="action-btn act-off" title="Deactivate" data-action="toggle" data-id="{{ $driver->UserID }}">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        @else
                                            <button type="button" class="action-btn act-on" title="Activate" data-action="toggle" data-id="{{ $driver->UserID }}">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        @endif
                                        <button type="button" class="action-btn act-delete" title="Delete" data-action="delete" data-id="{{ $driver->UserID }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $drivers->links('pagination::bootstrap-5') }}
            </div>

        @else

            <div class="empty-state">
                <i class="bi bi-person-badge"></i>
                @if ($search !== '' || $filter !== 'all')
                    <h5>No drivers match your search</h5>
                    <p>Try another keyword or reset the filters.</p>
                @else
                    <h5>No bus drivers yet</h5>
                    <p>Driver accounts are created in <a href="{{ route('users.index') }}">Manage Users</a>.</p>
                @endif
            </div>

        @endif
    </div>
</div>




{{-- ================= DETAILS MODAL ================= --}}
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sr-modal">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="detailsTitle">Driver</h5>
                    <p class="modal-sub" id="detailsSub"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body" id="detailsBody"></div>

            <div class="modal-footer">
                <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Close</button>
                
                <button type="button" class="btn-sr btn-sr-primary" id="detailsAssignBtn"><i class="bi bi-calendar-plus"></i> Assign Schedules</button>
            </div>
        </div>
    </div>
</div>

{{-- Hidden form used by "End trip" in the details modal --}}
<form method="POST" action="" id="endTripForm" class="d-none">
    @csrf
</form>

{{-- Hidden form used by the ✕ buttons in the details modal --}}
<form method="POST" action="" id="removeForm" class="d-none">
    @csrf
    @method('DELETE')
    <input type="hidden" name="ScheduleID" id="removeScheduleId">
</form>


{{-- ================= ASSIGN SCHEDULES MODAL ================= --}}
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sr-modal">
            <form method="POST" action="" id="assignForm">
                @csrf

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Assign Schedules</h5>
                        <p class="modal-sub" id="assignSub"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div id="assignNotice"></div>

                    <div class="as-tools">
                        <input type="text" id="assignSearch" class="form-control" placeholder="Filter, e.g. 07:15, Friday or PAP">
                        <button type="button" class="btn-sr btn-sr-light btn-sr-sm" id="assignClear">Clear selection</button>
                    </div>

                    <div class="as-list" id="assignList"></div>
                </div>

                <div class="modal-footer">
                    <span class="as-count" id="assignCount">0 selected</span>
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary" id="assignSubmit" disabled><i class="bi bi-check-lg"></i> Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= ACTIVATE / DEACTIVATE MODAL ================= --}}
<div class="modal fade" id="toggleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sr-modal">
            <form method="POST" action="" id="toggleForm">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="toggleTitle">Deactivate Driver</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body" id="toggleBody"></div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary" id="toggleSubmit">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= DELETE MODAL ================= --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sr-modal">
            <form method="POST" action="" id="deleteForm">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title">Delete Driver</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body" id="deleteBody"></div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-danger" id="deleteSubmit"><i class="bi bi-trash"></i> Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const DRIVERS = @json($driverData);
    const SCHEDULES = @json($scheduleData);
    const ORDER = @json($scheduleOrder);
    
    const OPEN_DRIVER = @json($openDriver);
    const TODAY = @json($today);

    const $ = id => document.getElementById(id);
    const modal = id => bootstrap.Modal.getOrCreateInstance($(id));

    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const plural = (n, word) => n + ' ' + word + (n === 1 ? '' : 's');

    const routeText = route => route.length
        ? route.map(esc).join('<span class="arrow">→</span>')
        : '<span style="color:#C0392B;">No stops yet</span>';

    const busText = s => s.busPlate ? '<span class="plate">' + esc(s.busPlate) + '</span>' : 'No fixed bus';

    // Open one modal after another has fully closed
    function switchModal(fromId, then) {
        const el = $(fromId);
        el.addEventListener('hidden.bs.modal', function handler() {
            el.removeEventListener('hidden.bs.modal', handler);
            then();
        });
        modal(fromId).hide();
    }





    /* ================= Details ================= */

    let detailsId = null;

    function assignedByDay(d) {
        const mine = new Set(d.assigned);
        return ORDER.filter(sid => mine.has(sid)).map(sid => SCHEDULES[sid]).filter(Boolean);
    }

    function openDetails(id) {
        const d = DRIVERS[id];
        if (!d) return;

        detailsId = id;

        $('detailsTitle').textContent = d.name;
        $('detailsSub').textContent = d.email;

        const status = d.status === 'Active'
            ? '<span class="badge-sr b-active"><span class="dot"></span>Active</span>'
            : '<span class="badge-sr b-inactive"><span class="dot"></span>Inactive</span>';

        const rating = d.rating !== null
            ? '<i class="bi bi-star-fill star"></i> ' + d.rating.toFixed(1) + ' <span class="muted" style="font-size:13px;">(' + plural(d.ratingCount, 'rating') + ')</span>'
            : '<span class="muted">No ratings yet</span>';

        let trip = '';
        if (d.currentTrip) {
            trip = '<div class="notice notice-ok mb-0 mt-3"><i class="bi bi-broadcast me-1"></i><strong>On trip now:</strong> '
                + '<span class="plate">' + esc(d.currentTrip.bus) + '</span> · ' + esc(d.currentTrip.schedule)
                + ' · at ' + esc(d.currentTrip.stop) + ' · since ' + esc(d.currentTrip.started ?? '-')
                + '<div class="mt-2"><button type="button" class="btn btn-sm btn-outline-danger" data-end-trip>'
                + '<i class="bi bi-stop-circle me-1"></i>End trip</button>'
                + ' <span class="muted" style="font-size:12px;">Only if the driver forgot to tap Complete Trip.</span></div>'
                + '</div>';
        }

        const list = assignedByDay(d);
        let assignedHtml = '';

        if (!list.length) {
            assignedHtml = '<div class="empty-box">No schedule assigned. This driver can still cover any active schedule running today.</div>';
        } else {
            let day = null;
            list.forEach(s => {
                if (s.day !== day) {
                    day = s.day;
                    assignedHtml += '<div class="day-head">' + esc(day) + (day === TODAY ? ' · Today' : '') + '</div>';
                }

                const others = s.drivers.filter(x => x.id !== d.id).map(x => x.name);

                assignedHtml += '<div class="asg-item">'
                    + '<span class="asg-time">' + esc(s.start) + ' – ' + esc(s.end) + '</span>'
                    + '<span class="asg-main"><div class="asg-route">' + routeText(s.route) + '</div>'
                    + '<div class="asg-meta">' + busText(s)
                    + (s.status !== 'Active' ? ' · <span class="badge-sr b-inactive" style="padding:2px 8px;font-size:12px;">Inactive</span>' : '')
                    + (others.length ? ' · Also: ' + esc(others.join(', ')) : '') + '</div></span>'
                    + '<button type="button" class="asg-remove" title="Remove assignment" data-remove="' + s.id + '"><i class="bi bi-x-lg"></i></button>'
                    + '</div>';
            });
        }

        $('detailsBody').innerHTML =
            '<div class="dt-grid">'
            + '<div class="dt-item"><div class="dt-label">Contact</div><div class="dt-value">' + esc(d.contact || '-') + '</div></div>'
            + '<div class="dt-item"><div class="dt-label">Status</div><div class="dt-value">' + status + '</div></div>'
            + '<div class="dt-item"><div class="dt-label">Trips Driven</div><div class="dt-value">' + d.tripsCount + '</div></div>'
            + '<div class="dt-item" style="grid-column:span 3;"><div class="dt-label">Student Rating</div><div class="dt-value">' + rating + '</div></div>'
            + '</div>'
            + trip
            + '<div class="dt-section"><div class="dt-section-head"><h6>Assigned Schedules (' + list.length + ')</h6>'
            + (d.todayCount ? '<span class="badge-sr b-today">' + d.todayCount + ' today</span>' : '') + '</div>'
            + assignedHtml + '</div>';

        modal('detailsModal').show();
    }

    // End trip (driver forgot Complete Trip): checks out students too.
    $('detailsBody').addEventListener('click', function (e) {
        const btn = e.target.closest('[data-end-trip]');
        if (!btn) return;

        const d = DRIVERS[detailsId];
        if (!d || !d.currentTrip) return;

        if (!confirm('End the trip on ' + d.currentTrip.bus + ' (' + d.currentTrip.schedule + ')?\n\n'
            + 'Use this only if ' + d.name + ' forgot to tap Complete Trip. Students still on board '
            + 'will be checked out, and the driver\'s app stops sharing location.')) return;

        btn.disabled = true;
        $('endTripForm').action = d.currentTrip.endUrl;
        $('endTripForm').submit();
    });

    $('detailsBody').addEventListener('click', function (e) {
        const btn = e.target.closest('[data-remove]');
        if (!btn) return;

        btn.disabled = true;
        $('removeForm').action = DRIVERS[detailsId].removeUrl;
        $('removeScheduleId').value = btn.dataset.remove;
        $('removeForm').submit();
    });

    
    $('detailsAssignBtn').addEventListener('click', () => { const id = detailsId; switchModal('detailsModal', () => openAssign(id)); });


    /* ================= Assign many ================= */

    function updateAssignCount() {
        const n = $('assignList').querySelectorAll('input:checked:not(:disabled)').length;
        $('assignCount').textContent = n + ' selected';
        $('assignSubmit').disabled = n === 0;
    }

    function openAssign(id) {
        const d = DRIVERS[id];
        if (!d) return;

        $('assignForm').action = d.assignUrl;
        $('assignSub').textContent = d.name + ' · ' + plural(d.assigned.length, 'schedule') + ' assigned';
        $('assignSearch').value = '';

        $('assignNotice').innerHTML = d.status !== 'Active'
            ? '<div class="notice notice-warn"><i class="bi bi-exclamation-triangle me-1"></i>This driver is Inactive and cannot sign in until the account is activated.</div>'
            : '';

        const mineSet = new Set(d.assigned);
        const mine = d.assigned.map(sid => SCHEDULES[sid]).filter(Boolean);

        let html = '';
        let day = null;

        ORDER.forEach(sid => {
            const s = SCHEDULES[sid];

            if (s.day !== day) {
                if (day !== null) html += '</div>';
                day = s.day;
                html += '<div class="as-group" data-day="' + esc(day) + '">'
                    + '<div class="as-day"><span>' + esc(day) + (day === TODAY ? ' · Today' : '') + '</span>'
                    + '<button type="button" class="as-day-btn" data-select-day="' + esc(day) + '">Select all</button></div>';
            }

            const isMine = mineSet.has(sid);
            const clash = !isMine && mine.find(m => m.day === s.day && m.start < s.end && m.end > s.start);
            const others = s.drivers.filter(x => x.id !== d.id).map(x => x.name);
            const text = (s.day + ' ' + s.start + ' ' + s.route.join(' ') + ' ' + (s.busPlate || '')).toLowerCase();

            html += '<label class="as-row' + (isMine ? ' is-mine' : '') + '" data-text="' + esc(text) + '">'
                + '<input type="checkbox" name="ScheduleIDs[]" value="' + sid + '"' + (isMine ? ' checked disabled' : '') + '>'
                + '<span><span class="as-label">' + esc(s.start) + ' – ' + esc(s.end) + '</span>'
                + (s.status !== 'Active' ? '<span class="badge-sr b-inactive" style="padding:2px 8px;font-size:12px;">Inactive</span>' : '')
                + '<div class="as-sub asg-route">' + routeText(s.route) + '</div>'
                + '<div class="as-sub">' + busText(s) + (others.length ? ' · Assigned: ' + esc(others.join(', ')) : ' · No driver assigned') + '</div>'
                + (isMine ? '<div class="as-note ok"><i class="bi bi-check2"></i> Already assigned</div>'
                    : clash ? '<div class="as-note warn"><i class="bi bi-exclamation-triangle"></i> Overlaps ' + esc(clash.label) + ', will be skipped</div>' : '')
                + '</span></label>';
        });

        if (day !== null) html += '</div>';

        $('assignList').innerHTML = html || '<div class="p-3 muted">No schedules yet. Create or import them in Manage Bus Schedule.</div>';

        updateAssignCount();
        modal('assignModal').show();
    }

    $('assignList').addEventListener('change', updateAssignCount);

    $('assignList').addEventListener('click', function (e) {
        const btn = e.target.closest('[data-select-day]');
        if (!btn) return;

        e.preventDefault();
        btn.closest('.as-group').querySelectorAll('.as-row').forEach(row => {
            const box = row.querySelector('input');
            if (!box.disabled && row.style.display !== 'none') box.checked = true;
        });
        updateAssignCount();
    });

    $('assignSearch').addEventListener('input', function () {
        const term = this.value.trim().toLowerCase();

        $('assignList').querySelectorAll('.as-group').forEach(group => {
            let visible = 0;
            group.querySelectorAll('.as-row').forEach(row => {
                const show = !term || row.dataset.text.includes(term);
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            group.style.display = visible ? '' : 'none';
        });
    });

    $('assignClear').addEventListener('click', function () {
        $('assignList').querySelectorAll('input:not(:disabled)').forEach(box => box.checked = false);
        updateAssignCount();
    });


    /* ================= Activate / Deactivate ================= */

    function openToggle(id) {
        const d = DRIVERS[id];
        if (!d) return;

        const deactivating = d.status === 'Active';
        let html = '<p class="mb-1" style="color:#17253A;font-size:17px;font-weight:700;">' + esc(d.name) + '</p>';
        let blocked = false;

        if (deactivating) {
            if (d.currentTrip) {
                blocked = true;
                html += '<div class="notice notice-danger mt-3 mb-0"><i class="bi bi-broadcast me-1"></i>This driver is on a trip right now ('
                    + esc(d.currentTrip.bus) + '). Deactivate after the trip is completed.</div>';
            } else {
                html += '<div class="notice notice-warn mt-3 mb-0"><i class="bi bi-pause-circle me-1"></i>'
                    + 'The driver will be signed out of the app and cannot sign in until activated again.'
                    + (d.assigned.length ? '<br>They are assigned to ' + plural(d.assigned.length, 'schedule') + '; other drivers can cover them.' : '')
                    + '</div>';
            }
        } else {
            html += '<div class="notice notice-info mt-3 mb-0"><i class="bi bi-play-circle me-1"></i>The driver will be able to sign in to the app again.</div>';
        }

        $('toggleTitle').textContent = deactivating ? 'Deactivate Driver' : 'Activate Driver';
        $('toggleBody').innerHTML = html;
        $('toggleForm').action = deactivating ? d.deactivateUrl : d.activateUrl;
        $('toggleSubmit').className = 'btn-sr ' + (deactivating ? 'btn-sr-danger' : 'btn-sr-primary');
        $('toggleSubmit').innerHTML = deactivating ? '<i class="bi bi-pause-circle"></i> Deactivate' : '<i class="bi bi-play-circle"></i> Activate';
        $('toggleSubmit').classList.toggle('d-none', blocked);

        modal('toggleModal').show();
    }


    /* ================= Delete ================= */

    function openDelete(id) {
        const d = DRIVERS[id];
        if (!d) return;

        let html = '<p class="mb-1" style="color:#17253A;font-size:17px;font-weight:700;">' + esc(d.name) + '</p>'
            + '<div class="muted" style="font-size:14px;">' + esc(d.email) + '</div>';
        let blocked = true;

        if (d.tripsCount > 0) {
            html += '<div class="notice notice-danger mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>'
                + 'This driver has ' + plural(d.tripsCount, 'trip') + ' in history, so the account cannot be deleted '
                + '(their trips and ratings would lose the driver). <strong>Deactivate it instead.</strong></div>';
        } else {
            blocked = false;
            html += '<div class="notice notice-warn mt-3 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>'
                + 'The account will be deleted permanently'
                + (d.assigned.length ? ', together with ' + plural(d.assigned.length, 'schedule assignment') : '')
                + '. This cannot be undone.</div>';
        }

        $('deleteBody').innerHTML = html;
        $('deleteForm').action = d.deleteUrl;
        $('deleteSubmit').classList.toggle('d-none', blocked);

        modal('deleteModal').show();
    }


    /* ================= Row buttons ================= */

    document.querySelectorAll('[data-action]').forEach(btn => btn.addEventListener('click', function () {
        const id = Number(this.dataset.id);

        switch (this.dataset.action) {
            case 'details': openDetails(id); break;
            case 'assign': openAssign(id); break;
            
            case 'toggle': openToggle(id); break;
            case 'delete': openDelete(id); break;
        }
    }));


    /* ================= Reopen after errors / actions ================= */

    if (OPEN_DRIVER && DRIVERS[OPEN_DRIVER]) {
        openDetails(OPEN_DRIVER);
    }
});
</script>
@endpush