@extends('layouts.admin')

@section('title', 'Manage Bus Schedule')

@section('page-title', 'Manage Bus Schedule')


@push('styles')
<style>
    /* ===== Card & header ===== */
    .sch-card { background:#FFFFFF; border:1px solid #E7EBEF; border-radius:18px; padding:28px; box-shadow:0 4px 16px rgba(23,37,58,.04); }
    .sch-header { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:22px; }
    .sch-header h4 { margin:0; color:#17253A; font-size:21px; font-weight:700; }
    .sch-header p { margin:6px 0 0; color:#8994A5; font-size:14px; }
    .sch-alert { border:none; border-radius:12px; font-size:14px; }

    .btn-sr { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 20px; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; border:1px solid transparent; transition:.2s ease; }
    .btn-sr-primary { background:#08BBD0; color:#FFFFFF; }
    .btn-sr-primary:hover { background:#2C7C96; color:#FFFFFF; }
    .btn-sr-light { background:#FFFFFF; color:#4B5A70; border-color:#DCE2E8; }
    .btn-sr-light:hover { background:#F5F7F9; color:#17253A; }
    .btn-sr-danger { background:#D9534F; color:#FFFFFF; }
    .btn-sr-danger:hover { background:#B94440; color:#FFFFFF; }

    .header-actions { display:flex; gap:10px; flex-wrap:wrap; }
    .import-steps { margin:0 0 16px; padding:14px 16px 14px 34px; background:#F2FCFD; border-radius:12px; color:#2C7C96; font-size:13.5px; }
    .import-steps li { padding:2px 0; }
    .import-steps a { color:#087F8E; font-weight:700; }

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
    .ic-amber { background:#FFF6E5; color:#C98A06; }
    .ic-green { background:#E8F7EE; color:#1E9E5A; }

    /* ===== Filters ===== */
    .sch-filters { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
    .sch-filters .search-box { position:relative; flex:1 1 280px; }
    .sch-filters .search-box i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#8994A5; font-size:15px; }
    .sch-filters .search-box input { padding-left:40px; }
    .sch-filters .form-control, .sch-filters .form-select { min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; color:#4B5A70; }
    .sch-filters .form-select { flex:0 0 190px; }
    .sch-filters .form-control:focus, .sch-filters .form-select:focus { border-color:#08BBD0; box-shadow:0 0 0 3px rgba(8,187,208,.12); }
    .result-note { color:#8994A5; font-size:13.5px; margin-bottom:12px; }

    /* ===== Table ===== */
    .sch-table-wrap { overflow-x:auto; }
    .sch-table { width:100%; border-collapse:separate; border-spacing:0; }
    .sch-table thead th { padding:14px 16px; background:#F5F7F9; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; border-bottom:1px solid #E7EBEF; white-space:nowrap; }
    .sch-table thead th:first-child { border-top-left-radius:10px; }
    .sch-table thead th:last-child { border-top-right-radius:10px; }
    .sch-table tbody td { padding:17px 16px; color:#4B5A70; font-size:14.5px; border-bottom:1px solid #EEF1F4; vertical-align:middle; }
    .sch-table tbody tr:last-child td { border-bottom:none; }
    .sch-table tbody tr:hover { background:#FAFCFD; }
    .day-name { color:#17253A; font-weight:700; font-size:15px; white-space:nowrap; }
    .sch-sub { color:#8994A5; font-size:13px; margin-top:3px; white-space:nowrap; }
    .time-display { display:inline-flex; align-items:center; gap:7px; color:#2C7C96; font-weight:600; white-space:nowrap; }
    .time-display i { color:#08BBD0; }
    .plate { display:inline-block; padding:4px 10px; border-radius:8px; background:#17253A; color:#FFFFFF; font-size:13.5px; font-weight:700; letter-spacing:.6px; white-space:nowrap; }
    .muted { color:#8994A5; }

    /* ===== Driver names ===== */
    .driver-list { display:flex; flex-direction:column; align-items:flex-start; gap:5px; }
    .driver-name { display:inline-flex; align-items:center; gap:7px; color:#17253A; font-weight:600; font-size:14.5px; white-space:nowrap; }
    .driver-name i { color:#08BBD0; font-size:15px; }
    .driver-more { color:#2C7C96; font-size:13px; font-weight:600; }

    /* ===== Badges ===== */
    .badge-sr { display:inline-flex; align-items:center; gap:6px; padding:6px 11px; border-radius:20px; font-size:13px; font-weight:600; white-space:nowrap; }
    .badge-sr .dot { width:7px; height:7px; border-radius:50%; background:currentColor; }
    .b-active { background:#E7F8FA; color:#087F8E; }
    .b-inactive { background:#F0F2F5; color:#6D7785; }
    .b-running { background:#E8F7EE; color:#1E9E5A; }
    .b-today { background:#E8F5F8; color:#2C7C96; padding:3px 9px; font-size:12px; margin-left:6px; }
    .b-nobus { background:#FFF6E5; color:#A8730A; }
    .b-warn { background:#FFF0F0; color:#C0392B; padding:3px 9px; font-size:12px; }
    .status-stack { display:flex; flex-direction:column; align-items:flex-start; gap:6px; }

    /* ===== Action buttons ===== */
    .action-buttons { display:flex; align-items:center; gap:7px; }
    .action-btn { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border-radius:9px; border:1px solid #E7EBEF; background:#FFFFFF; font-size:16px; transition:.2s ease; }
    .action-view { color:#2C7C96; }
    .action-view:hover { background:#E8F5F8; border-color:#B9E7ED; }
    .action-edit { color:#08A9BC; }
    .action-edit:hover { background:#E8F9FB; border-color:#A9E6ED; }
    .action-delete { color:#D9534F; }
    .action-delete:hover { background:#FFF0F0; border-color:#F2C1C1; }

    /* ===== Empty state ===== */
    .empty-state { padding:60px 20px; text-align:center; color:#8994A5; }
    .empty-state i { display:block; margin-bottom:12px; font-size:44px; color:#C8D0D9; }
    .empty-state h5 { margin-bottom:6px; color:#4B5A70; font-size:16px; font-weight:600; }
    .empty-state p { margin:0; font-size:14px; }

    /* ===== Modals ===== */
    .sch-modal { border:none; border-radius:18px; }
    .sch-modal .modal-header { padding:22px 26px 16px; border-bottom:1px solid #E7EBEF; align-items:flex-start; }
    .sch-modal .modal-title { color:#17253A; font-size:19px; font-weight:700; }
    .sch-modal .modal-sub { margin:5px 0 0; color:#8994A5; font-size:13.5px; }
    .sch-modal .modal-body { padding:22px 26px; }
    .sch-modal .modal-footer { padding:16px 26px 22px; border-top:1px solid #E7EBEF; gap:10px; }
    .sch-modal .form-label { color:#4B5A70; font-size:13.5px; font-weight:600; margin-bottom:7px; }
    .sch-modal .form-control, .sch-modal .form-select { min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; color:#4B5A70; }
    .sch-modal .form-control:focus, .sch-modal .form-select:focus { border-color:#08BBD0; box-shadow:0 0 0 3px rgba(8,187,208,.12); }
    .required { color:#D9534F; }
    .form-error { margin-top:6px; color:#D9534F; font-size:13px; }
    .form-help { margin-top:6px; color:#8994A5; font-size:12.5px; }

    /* ===== Details modal ===== */
    .dt-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:12px; }
    .dt-item { padding:15px 16px; border:1px solid #E7EBEF; border-radius:12px; background:#FAFCFD; }
    .dt-label { margin-bottom:6px; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; }
    .dt-value { color:#17253A; font-size:15px; font-weight:600; }
    .dt-section { margin-top:20px; }
    .dt-section h6 { color:#17253A; font-size:15px; font-weight:700; margin-bottom:10px; }
    .muted-note { color:#8994A5; font-size:14px; }
    .trip-row { display:flex; flex-wrap:wrap; align-items:center; gap:12px; padding:11px 14px; border:1px solid #CDEFD9; background:#F4FBF7; border-radius:10px; font-size:14px; margin-bottom:8px; }
    .stop-list { margin:0; padding-left:22px; color:#4B5A70; font-size:14.5px; }
    .stop-list li { padding:3px 0; }
    .chip { display:inline-block; padding:6px 12px; border-radius:20px; background:#F0F2F5; color:#17253A; font-size:13.5px; font-weight:600; margin:0 6px 6px 0; }
    .plan-note { margin-top:18px; padding:12px 14px; border-radius:10px; background:#F2FCFD; color:#2C7C96; font-size:13.5px; }

    /* ===== Delete modal ===== */
    .del-name { color:#17253A; font-size:17px; font-weight:700; margin:0; }
    .del-box { margin-top:14px; padding:14px 16px; border-radius:12px; font-size:14px; }
    .del-box ul { margin:8px 0 0; padding-left:20px; }
    .del-box.blocked { background:#FFF0F0; color:#A33A36; }
    .del-box.ok { background:#FFF8EC; color:#8A5D05; }

    @media (max-width: 1199px) { .sum-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    @media (max-width: 767px) {
        .sch-card { padding:20px; }
        .sch-header { flex-direction:column; align-items:flex-start; }
        .sch-header .btn-sr { width:100%; }
        .sum-grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
        .sch-filters .form-select { flex:1 1 100%; }
        .dt-grid { grid-template-columns:1fr; }
    }
</style>
@endpush


@section('content')

@php
    $addOld = $errors->addSchedule->any();

    $cards = [
        'all' => ['label' => 'All Schedules', 'icon' => 'bi-calendar3', 'tone' => 'ic-blue'],
        'active' => ['label' => 'Active', 'icon' => 'bi-check-circle', 'tone' => 'ic-cyan'],
        'inactive' => ['label' => 'Inactive', 'icon' => 'bi-pause-circle', 'tone' => 'ic-grey'],
        'nobus' => ['label' => 'No Fixed Bus', 'icon' => 'bi-shuffle', 'tone' => 'ic-amber'],
        'running' => ['label' => 'Running Now', 'icon' => 'bi-broadcast', 'tone' => 'ic-green'],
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
            <div class="alert {{ $style[0] }} sch-alert alert-dismissible fade show" role="alert">
                <i class="bi {{ $style[1] }} me-2"></i>{{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach


    <div class="sch-card">

        {{-- Header --}}
        <div class="sch-header">
            <div>
                <h4>Bus Schedule Management</h4>
                <p>A schedule is the plan: day, time, stops, assigned drivers and an optional planned bus.</p>
            </div>

            <div class="header-actions">
                <button type="button" class="btn-sr btn-sr-light" data-bs-toggle="modal" data-bs-target="#importScheduleModal">
                    <i class="bi bi-file-earmark-excel"></i> Import Excel
                </button>

                <button type="button" class="btn-sr btn-sr-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                    <i class="bi bi-plus-lg"></i> Add Schedule
                </button>
            </div>
        </div>


        {{-- Summary cards (also filters) --}}
        <div class="sum-grid">
            @foreach ($cards as $key => $card)
                <a
                    href="{{ route('schedules.index', array_filter(['q' => $search, 'day' => $day, 'filter' => $key === 'all' ? null : $key])) }}"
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


        {{-- Search & filter --}}
        <form method="GET" action="{{ route('schedules.index') }}" class="sch-filters">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif

            <div class="search-box">
                <i class="bi bi-search"></i>
                <input
                    type="text"
                    name="q"
                    class="form-control"
                    value="{{ $search }}"
                    placeholder="Search driver name or bus plate"
                >
            </div>

            <select name="day" class="form-select">
                <option value="">All days</option>
                @foreach ($days as $d)
                    <option value="{{ $d }}" @selected($day === $d)>{{ $d }}{{ $d === $today ? ' (today)' : '' }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn-sr btn-sr-primary">
                <i class="bi bi-funnel"></i> Search
            </button>

            @if ($search !== '' || $day || $filter !== 'all')
                <a href="{{ route('schedules.index') }}" class="btn-sr btn-sr-light">Reset</a>
            @endif
        </form>


        @if ($schedules->count() > 0)

            <div class="result-note">
                Showing {{ $schedules->firstItem() }}–{{ $schedules->lastItem() }} of {{ $schedules->total() }} schedule(s)
            </div>

            <div class="sch-table-wrap">
                <table class="sch-table">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Driver</th>
                            <th>Planned Bus</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                {{-- Day --}}
                                <td>
                                    <div class="day-name">
                                        {{ $schedule->Day }}
                                        @if ($schedule->Day === $today)
                                            <span class="badge-sr b-today">Today</span>
                                        @endif
                                    </div>
                                    <div class="sch-sub">
                                        {{ $schedule->stops_count }} {{ Str::plural('stop', $schedule->stops_count) }}
                                        · {{ $schedule->trips_count }} {{ Str::plural('trip', $schedule->trips_count) }}
                                    </div>
                                        @if ($schedule->stops_count < 2)
                                        <a href="{{ route('bus-routes.index', ['edit' => $schedule->ScheduleID]) }}"
                                           class="badge-sr b-warn mt-1" style="text-decoration:none;">
                                            <i class="bi bi-signpost-split"></i>
                                            {{ $schedule->stops_count === 0 ? 'No stops yet' : 'Only 1 stop' }} · Add
                                        </a>
                                    @endif
                                </td>

                                {{-- Time --}}
                                <td>
                                    <span class="time-display">
                                        <i class="bi bi-clock"></i>
                                        {{ $schedule->StartTime?->format('H:i') }} – {{ $schedule->EndTime?->format('H:i') }}
                                    </span>
                                </td>

                                {{-- Driver --}}
                                <td>
                                    <div class="driver-list">
                                        @forelse ($details[$schedule->ScheduleID]['drivers']->take(2) as $driverName)
                                            <span class="driver-name">
                                                <i class="bi bi-person-badge"></i>{{ $driverName }}
                                            </span>
                                        @empty
                                            <span class="muted">No driver assigned</span>
                                        @endforelse

                                        @if ($schedule->drivers_count > 2)
                                            <span class="driver-more">+{{ $schedule->drivers_count - 2 }} more</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Planned bus --}}
                                <td>
                                    @if ($schedule->bus)
                                        <span class="plate">{{ $schedule->bus->BusPlateNo }}</span>
                                        @if ($schedule->bus->BusStatus !== 'Active')
                                            <div class="mt-1"><span class="badge-sr b-warn">Bus Not in Service</span></div>
                                        @endif
                                    @else
                                        <span class="badge-sr b-nobus"><i class="bi bi-shuffle"></i> No fixed bus</span>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td>
                                    <div class="status-stack">
                                        @if ($schedule->Status === 'Active')
                                            <span class="badge-sr b-active"><span class="dot"></span>Active</span>
                                        @else
                                            <span class="badge-sr b-inactive"><span class="dot"></span>{{ $schedule->Status }}</span>
                                        @endif

                                        @if ($schedule->active_trips_count > 0)
                                            <span class="badge-sr b-running">
                                                <i class="bi bi-broadcast"></i>
                                                {{ $schedule->active_trips_count }} running
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Actions --}}
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="action-btn action-view" title="View details" data-action="details" data-id="{{ $schedule->ScheduleID }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="action-btn action-edit" title="Edit" data-action="edit" data-id="{{ $schedule->ScheduleID }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="action-btn action-delete" title="Delete" data-action="delete" data-id="{{ $schedule->ScheduleID }}">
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
                {{ $schedules->links('pagination::bootstrap-5') }}
            </div>

        @else

            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                @if ($search !== '' || $day || $filter !== 'all')
                    <h5>No schedules match your search</h5>
                    <p>Try another keyword or reset the filters.</p>
                @else
                    <h5>No Bus Schedules Found</h5>
                    <p>Create your first bus schedule to get started.</p>
                @endif
            </div>

        @endif

    </div>
</div>


{{-- ================= ADD MODAL ================= --}}
<div class="modal fade" id="addScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content sch-modal">
            <form method="POST" action="{{ route('schedules.store') }}">
                @csrf

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Add Bus Schedule</h5>
                        <p class="modal-sub">Stops are added in Manage Bus Route; drivers in Manage Bus Driver.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="add_Day" class="form-label">Day <span class="required">*</span></label>
                            <select id="add_Day" name="Day" class="form-select @error('Day', 'addSchedule') is-invalid @enderror" required>
                                <option value="">Select day</option>
                                @foreach ($days as $d)
                                    <option value="{{ $d }}" @selected($addOld && old('Day') === $d)>{{ $d }}</option>
                                @endforeach
                            </select>
                            @error('Day', 'addSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="add_Status" class="form-label">Status <span class="required">*</span></label>
                            <select id="add_Status" name="Status" class="form-select @error('Status', 'addSchedule') is-invalid @enderror" required>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}" @selected(($addOld ? old('Status') : 'Active') === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            @error('Status', 'addSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                            <div class="form-help">Drivers can only start trips on Active schedules.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="add_StartTime" class="form-label">Start Time <span class="required">*</span></label>
                            <input
                                type="time"
                                id="add_StartTime"
                                name="StartTime"
                                class="form-control @error('StartTime', 'addSchedule') is-invalid @enderror"
                                value="{{ $addOld ? old('StartTime') : '' }}"
                                required
                            >
                            @error('StartTime', 'addSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="add_EndTime" class="form-label">End Time <span class="required">*</span></label>
                            <input
                                type="time"
                                id="add_EndTime"
                                name="EndTime"
                                class="form-control @error('EndTime', 'addSchedule') is-invalid @enderror"
                                value="{{ $addOld ? old('EndTime') : '' }}"
                                required
                            >
                            @error('EndTime', 'addSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-12">
                            <label for="add_BusID" class="form-label">Planned Bus (optional)</label>
                            <select id="add_BusID" name="BusID" class="form-select @error('BusID', 'addSchedule') is-invalid @enderror">
                                <option value="">No fixed bus (driver selects at start)</option>
                                @foreach ($buses as $bus)
                                    <option value="{{ $bus->BusID }}" @selected($addOld && (string) old('BusID') === (string) $bus->BusID)>
                                        {{ $bus->BusPlateNo }}
                                    </option>
                                @endforeach
                            </select>
                            @error('BusID', 'addSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                            <div class="form-help">
                                @if ($buses->isEmpty())
                                    No bus is In Service right now, so the schedule will have no fixed bus.
                                @else
                                    Only In Service buses are listed. Drivers confirm the actual bus when they start a trip.
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary"><i class="bi bi-check-lg"></i> Create Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= EDIT MODAL ================= --}}
<div class="modal fade" id="editScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content sch-modal">
            <form method="POST" action="" id="editScheduleForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_schedule_id" id="edit_schedule_id">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Edit Bus Schedule</h5>
                        <p class="modal-sub" id="editSub">Changes apply to future trips. Running trips are not affected.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="edit_Day" class="form-label">Day <span class="required">*</span></label>
                            <select id="edit_Day" name="Day" class="form-select @error('Day', 'editSchedule') is-invalid @enderror" required>
                                @foreach ($days as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                            @error('Day', 'editSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="edit_Status" class="form-label">Status <span class="required">*</span></label>
                            <select id="edit_Status" name="Status" class="form-select @error('Status', 'editSchedule') is-invalid @enderror" required>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                            @error('Status', 'editSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                            <div class="form-help">Inactive = drivers can't start new trips on it.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="edit_StartTime" class="form-label">Start Time <span class="required">*</span></label>
                            <input
                                type="time"
                                id="edit_StartTime"
                                name="StartTime"
                                class="form-control @error('StartTime', 'editSchedule') is-invalid @enderror"
                                required
                            >
                            @error('StartTime', 'editSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="edit_EndTime" class="form-label">End Time <span class="required">*</span></label>
                            <input
                                type="time"
                                id="edit_EndTime"
                                name="EndTime"
                                class="form-control @error('EndTime', 'editSchedule') is-invalid @enderror"
                                required
                            >
                            @error('EndTime', 'editSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-12">
                            <label for="edit_BusID" class="form-label">Planned Bus (optional)</label>
                            <select id="edit_BusID" name="BusID" class="form-select @error('BusID', 'editSchedule') is-invalid @enderror">
                                <option value="">No fixed bus (driver selects at start)</option>
                                @foreach ($buses as $bus)
                                    <option value="{{ $bus->BusID }}">{{ $bus->BusPlateNo }}</option>
                                @endforeach
                            </select>
                            @error('BusID', 'editSchedule')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                            <div class="form-help">Only In Service buses are listed (plus the current bus, if it is Not in Service).</div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary"><i class="bi bi-check-lg"></i> Update Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= DETAILS MODAL ================= --}}
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sch-modal">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="detailsTitle">Schedule Details</h5>
                    <p class="modal-sub" id="detailsSub"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body" id="detailsBody"></div>

            <div class="modal-footer">
                <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn-sr btn-sr-primary" id="detailsEditBtn"><i class="bi bi-pencil"></i> Edit Schedule</button>
            </div>
        </div>
    </div>
</div>


{{-- ================= DELETE MODAL ================= --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sch-modal">
            <form method="POST" action="" id="deleteForm">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title">Delete Schedule</h5>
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
{{-- ================= IMPORT MODAL ================= --}}
<div class="modal fade" id="importScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sch-modal">
            <form method="POST" action="{{ route('schedules.import.preview') }}" enctype="multipart/form-data">
                @csrf

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Import Timetable (Excel)</h5>
                        <p class="modal-sub">You will see a preview before anything is saved.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <ol class="import-steps">
                        <li><a href="{{ route('schedules.import.template') }}"><i class="bi bi-download me-1"></i>Download the template</a> (already filled with the current Pekan timetable).</li>
                        <li>One row per departure: Day, Start Time, Departure and Arrival stops.</li>
                        <li>Stop names must match Manage Bus Route (see the "Stops & Buses" sheet).</li>
                    </ol>

                    <div class="mb-3">
                        <label for="import_file" class="form-label">Timetable file <span class="required">*</span></label>
                        <input
                            type="file"
                            id="import_file"
                            name="file"
                            class="form-control @error('file', 'importSchedule') is-invalid @enderror"
                            accept=".xlsx,.xls,.csv"
                            required
                        >
                        @error('file', 'importSchedule')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div class="form-help">.xlsx, .xls or .csv, up to 5 MB.</div>
                    </div>

                    <div>
                        <label for="import_trip_length" class="form-label">Default trip length (minutes) <span class="required">*</span></label>
                        <input
                            type="number"
                            id="import_trip_length"
                            name="trip_length"
                            min="5"
                            max="240"
                            class="form-control @error('trip_length', 'importSchedule') is-invalid @enderror"
                            value="{{ $errors->importSchedule->any() ? old('trip_length', 45) : 45 }}"
                            required
                        >
                        @error('trip_length', 'importSchedule')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div class="form-help">Used as End Time = Start + this length for rows with no End Time.</div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary"><i class="bi bi-eye"></i> Preview Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const SCHEDULES = @json($details);
    const EDIT_OLD = @json($editOld);

    const modal = id => bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    const $ = id => document.getElementById(id);

    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const plural = (n, word) => n + ' ' + word + (n === 1 ? '' : 's');

    const driverText = s => s.drivers.length ? s.drivers.join(', ') : 'No driver assigned';


    /* ---------- Edit ---------- */

    const editForm = $('editScheduleForm');

    function setBusOption(busId, plate) {
        const select = $('edit_BusID');

        select.querySelectorAll('option[data-temp]').forEach(o => o.remove());

        if (busId && !select.querySelector('option[value="' + busId + '"]')) {
            const option = new Option((plate || 'Current bus') + ' (Not in Service)', busId);
            option.dataset.temp = '1';
            select.appendChild(option);
        }

        select.value = busId ? String(busId) : '';
    }

    function fillEdit(data) {
        editForm.action = data.action;
        $('edit_schedule_id').value = data.id;
        $('edit_Day').value = data.day ?? 'Monday';
        $('edit_StartTime').value = data.start ?? '';
        $('edit_EndTime').value = data.end ?? '';
        $('edit_Status').value = data.status ?? 'Active';
        $('editSub').textContent = 'Driver: ' + (data.drivers ?? 'No driver assigned');
        setBusOption(data.busId, data.busPlate);
    }

    function clearEditErrors() {
        editForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        editForm.querySelectorAll('.form-error').forEach(el => el.remove());
    }

    function openEdit(id) {
        const s = SCHEDULES[id];
        if (!s) return;

        clearEditErrors();

        fillEdit({
            action: s.updateUrl,
            id: s.id,
            day: s.day,
            start: s.start,
            end: s.end,
            status: s.status,
            busId: s.busId,
            busPlate: s.busPlate,
            drivers: driverText(s),
        });

        modal('editScheduleModal').show();
    }


    /* ---------- Details ---------- */

    let detailsId = null;

    function openDetails(id) {
        const s = SCHEDULES[id];
        if (!s) return;

        detailsId = id;

        $('detailsTitle').textContent = s.day + ' · ' + (s.start ?? '-') + ' – ' + (s.end ?? '-');
        $('detailsSub').textContent = 'Driver: ' + driverText(s);

        const status = s.status === 'Active'
            ? '<span class="badge-sr b-active"><span class="dot"></span>Active</span>'
            : '<span class="badge-sr b-inactive"><span class="dot"></span>' + esc(s.status) + '</span>';

        let bus = '<span class="badge-sr b-nobus"><i class="bi bi-shuffle"></i> No fixed bus</span>';
        if (s.busPlate) {
            bus = '<span class="plate">' + esc(s.busPlate) + '</span>'
                + (s.busInService ? '' : ' <span class="badge-sr b-warn">Not in Service</span>');
        }

        const running = s.activeTrips.length
            ? s.activeTrips.map(t =>
                '<div class="trip-row">'
                + '<span class="plate">' + esc(t.bus) + '</span>'
                + '<span><i class="bi bi-person me-1"></i>' + esc(t.driver) + '</span>'
                + '<span class="muted"><i class="bi bi-geo-alt me-1"></i>' + esc(t.stop) + '</span>'
                + '<span class="muted"><i class="bi bi-clock me-1"></i>Since ' + esc(t.started ?? '-') + '</span>'
                + '</div>').join('')
            : '<div class="muted-note">No trip is running on this schedule right now.</div>';

        const stops = s.stops.length
            ? '<ol class="stop-list">' + s.stops.map(n => '<li>' + esc(n) + '</li>').join('') + '</ol>'
            : '<div class="muted-note">No stops yet. Add them in Manage Bus Route.</div>';

        const drivers = s.drivers.length
            ? s.drivers.map(n => '<span class="chip"><i class="bi bi-person-badge me-1"></i>' + esc(n) + '</span>').join('')
            : '<div class="muted-note">No driver assigned. Any driver can still cover this schedule. Assign drivers in Manage Bus Driver.</div>';

        $('detailsBody').innerHTML =
            '<div class="dt-grid">'
            + '<div class="dt-item"><div class="dt-label">Day</div><div class="dt-value">' + esc(s.day)
            + (s.isToday ? ' <span class="badge-sr b-today">Today</span>' : '') + '</div></div>'
            + '<div class="dt-item"><div class="dt-label">Time</div><div class="dt-value">' + esc(s.start) + ' – ' + esc(s.end) + '</div></div>'
            + '<div class="dt-item"><div class="dt-label">Planned Bus</div><div class="dt-value">' + bus + '</div></div>'
            + '<div class="dt-item"><div class="dt-label">Status</div><div class="dt-value">' + status + '</div></div>'
            + '</div>'
            + '<div class="dt-section"><h6>Assigned drivers (' + s.drivers.length + ')</h6>' + drivers + '</div>'
            + '<div class="dt-section"><h6>Running now (' + s.activeTrips.length + ')</h6>' + running + '</div>'
            + '<div class="dt-section"><h6>Stops (' + s.stops.length + ')</h6>' + stops + '</div>'
            + '<div class="dt-section"><h6>Trip history</h6><div class="muted-note">' + plural(s.tripsCount, 'trip') + ' recorded on this schedule.</div></div>'
            + '<div class="plan-note"><i class="bi bi-info-circle me-1"></i>The planned bus is only the plan. The driver confirms the actual bus when starting a trip, and several buses can run this schedule at the same time.</div>';

        modal('detailsModal').show();
    }

    $('detailsEditBtn').addEventListener('click', function () {
        const id = detailsId;
        const el = $('detailsModal');

        el.addEventListener('hidden.bs.modal', function handler() {
            el.removeEventListener('hidden.bs.modal', handler);
            openEdit(id);
        });

        modal('detailsModal').hide();
    });


    /* ---------- Delete ---------- */

    function openDelete(id) {
        const s = SCHEDULES[id];
        if (!s) return;

        let html = '<p class="del-name">' + esc(s.day) + ' · ' + esc(s.start) + ' – ' + esc(s.end) + '</p>'
            + '<div class="muted" style="font-size:14px;">Driver: ' + esc(driverText(s)) + '</div>';

        let blocked = true;

        if (s.activeTrips.length) {
            html += '<div class="del-box blocked"><i class="bi bi-broadcast me-1"></i>'
                + 'This schedule is running right now (' + plural(s.activeTrips.length, 'trip') + '). '
                + 'Wait until the trips are completed.</div>';
        } else if (s.tripsCount > 0) {
            html += '<div class="del-box blocked"><i class="bi bi-shield-lock me-1"></i>'
                + 'This schedule has ' + plural(s.tripsCount, 'trip') + ' in its history. '
                + 'Deleting it would also delete those trips and their check-ins, and unlink their feedback. '
                + '<strong>Set it to Inactive instead.</strong></div>';
        } else {
            blocked = false;
            html += '<div class="del-box ok"><i class="bi bi-exclamation-triangle me-1"></i>This will also remove:'
                + '<ul><li>' + plural(s.stops.length, 'stop') + ' from its route</li>'
                + '<li>' + plural(s.drivers.length, 'driver assignment') + '</li></ul>'
                + '<div class="mt-2">This cannot be undone.</div></div>';
        }

        $('deleteBody').innerHTML = html;
        $('deleteForm').action = s.deleteUrl;
        $('deleteSubmit').classList.toggle('d-none', blocked);

        modal('deleteModal').show();
    }


    /* ---------- Row buttons ---------- */

    document.querySelectorAll('[data-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;

            if (this.dataset.action === 'details') openDetails(id);
            if (this.dataset.action === 'edit') openEdit(id);
            if (this.dataset.action === 'delete') openDelete(id);
        });
    });


    /* ---------- Reopen modals after validation errors ---------- */

    @if ($errors->addSchedule->any())
        modal('addScheduleModal').show();
    @endif

    @if ($errors->importSchedule->any())
        modal('importScheduleModal').show();
    @endif

    if (EDIT_OLD) {
        const current = SCHEDULES[EDIT_OLD.id];

        fillEdit({
            action: EDIT_OLD.action,
            id: EDIT_OLD.id,
            day: EDIT_OLD.day,
            start: EDIT_OLD.start,
            end: EDIT_OLD.end,
            status: EDIT_OLD.status,
            busId: EDIT_OLD.busId,
            busPlate: current && String(current.busId) === String(EDIT_OLD.busId) ? current.busPlate : null,
            drivers: current ? driverText(current) : 'No driver assigned',
        });

        modal('editScheduleModal').show();
    }
});
</script>
@endpush