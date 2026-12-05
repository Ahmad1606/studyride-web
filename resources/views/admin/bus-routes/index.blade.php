@extends('layouts.admin')

@section('title', 'Manage Bus Route')

@section('page-title', 'Manage Bus Route')


@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    /* ===== Card, header, buttons ===== */
    .sr-card { background:#FFFFFF; border:1px solid #E7EBEF; border-radius:18px; padding:28px; box-shadow:0 4px 16px rgba(23,37,58,.04); }
    .sr-header { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:20px; }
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

    /* ===== Tabs ===== */
    .sr-tabs { display:flex; gap:6px; border-bottom:1px solid #E7EBEF; margin:-6px 0 24px; }
    .sr-tabs .tab-link { display:inline-flex; align-items:center; gap:8px; padding:12px 18px; border:none; background:none; color:#8994A5; font-size:15px; font-weight:600; border-bottom:3px solid transparent; margin-bottom:-1px; }
    .sr-tabs .tab-link.active { color:#17253A; border-bottom-color:#08BBD0; }
    .sr-tabs .tab-link .count { background:#F0F2F5; color:#4B5A70; border-radius:20px; padding:2px 9px; font-size:12.5px; }
    .tab-pane-sr { display:none; }
    .tab-pane-sr.active { display:block; }

    /* ===== Summary cards ===== */
    .sum-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:14px; margin-bottom:22px; }
    .sum-card { display:flex; align-items:center; gap:14px; padding:16px 18px; border:1px solid #E7EBEF; border-radius:14px; background:#FFFFFF; text-decoration:none; transition:.2s ease; }
    .sum-card:hover { border-color:#A9E6ED; }
    .sum-card.is-current { border-color:#08BBD0; background:#F2FCFD; box-shadow:0 0 0 3px rgba(8,187,208,.10); }
    .sum-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
    .sum-label { color:#8994A5; font-size:13px; font-weight:600; }
    .sum-value { color:#17253A; font-size:23px; font-weight:700; line-height:1.2; }
    .ic-blue { background:#E8F5F8; color:#2C7C96; }
    .ic-cyan { background:#E7F8FA; color:#08BBD0; }
    .ic-red { background:#FFF0F0; color:#D9534F; }
    .ic-amber { background:#FFF6E5; color:#C98A06; }

    /* ===== Filters ===== */
    .sr-filters { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
    .sr-filters .search-box { position:relative; flex:1 1 260px; }
    .sr-filters .search-box i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#8994A5; }
    .sr-filters .search-box input { padding-left:40px; }
    .sr-filters .form-control, .sr-filters .form-select { min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; color:#4B5A70; }
    .sr-filters .form-select { flex:0 0 190px; }
    .result-note { color:#8994A5; font-size:13.5px; margin-bottom:12px; }

    /* ===== Tables ===== */
    .sr-table-wrap { overflow-x:auto; }
    .sr-table { width:100%; border-collapse:separate; border-spacing:0; }
    .sr-table thead th { padding:14px 16px; background:#F5F7F9; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; border-bottom:1px solid #E7EBEF; white-space:nowrap; }
    .sr-table thead th:first-child { border-top-left-radius:10px; }
    .sr-table thead th:last-child { border-top-right-radius:10px; }
    .sr-table tbody td { padding:16px; color:#4B5A70; font-size:14.5px; border-bottom:1px solid #EEF1F4; vertical-align:middle; }
    .sr-table tbody tr:last-child td { border-bottom:none; }
    .sr-table tbody tr:hover { background:#FAFCFD; }
    .day-name { color:#17253A; font-weight:700; font-size:15px; white-space:nowrap; }
    .time-display { display:inline-flex; align-items:center; gap:7px; color:#2C7C96; font-weight:600; white-space:nowrap; }
    .time-display i { color:#08BBD0; }
    .route-line { line-height:1.75; color:#17253A; font-weight:500; }
    .route-line .arrow { color:#08BBD0; margin:0 5px; }
    .route-count { color:#8994A5; font-size:13px; }
    .stop-name { color:#17253A; font-weight:700; font-size:15px; }
    .coord { color:#8994A5; font-size:13.5px; text-decoration:none; }
    .coord:hover { color:#2C7C96; }
    .muted { color:#8994A5; }

    /* ===== Badges ===== */
    .badge-sr { display:inline-flex; align-items:center; gap:6px; padding:6px 11px; border-radius:20px; font-size:13px; font-weight:600; white-space:nowrap; }
    .badge-sr .dot { width:7px; height:7px; border-radius:50%; background:currentColor; }
    .b-active { background:#E7F8FA; color:#087F8E; }
    .b-inactive { background:#F0F2F5; color:#6D7785; }
    .b-running { background:#E8F7EE; color:#1E9E5A; }
    .b-today { background:#E8F5F8; color:#2C7C96; padding:3px 9px; font-size:12px; margin-left:6px; }
    .b-nostops { background:#FFF0F0; color:#C0392B; }
    .b-onestop { background:#FFF6E5; color:#A8730A; }
    .b-used { background:#E8F5F8; color:#2C7C96; }
    .b-unused { background:#F0F2F5; color:#6D7785; }
    .status-stack { display:flex; flex-direction:column; align-items:flex-start; gap:6px; }

    /* ===== Action buttons ===== */
    .action-buttons { display:flex; align-items:center; gap:7px; }
    .action-btn { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border-radius:9px; border:1px solid #E7EBEF; background:#FFFFFF; font-size:16px; transition:.2s ease; }
    .action-btn:disabled { opacity:.4; cursor:not-allowed; }
    .action-route { color:#08A9BC; }
    .action-route:hover:not(:disabled) { background:#E8F9FB; border-color:#A9E6ED; }
    .action-apply { color:#2C7C96; }
    .action-apply:hover:not(:disabled) { background:#E8F5F8; border-color:#B9E7ED; }
    .action-delete { color:#D9534F; }
    .action-delete:hover { background:#FFF0F0; border-color:#F2C1C1; }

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
    .sr-modal .form-control, .sr-modal .form-select { min-height:46px; border:1px solid #DCE2E8; border-radius:10px; font-size:14.5px; color:#4B5A70; }
    .sr-modal .form-control:focus, .sr-modal .form-select:focus { border-color:#08BBD0; box-shadow:0 0 0 3px rgba(8,187,208,.12); }
    .required { color:#D9534F; }
    .form-error { margin-top:6px; color:#D9534F; font-size:13px; }
    .form-help { margin-top:6px; color:#8994A5; font-size:12.5px; }
    .notice { padding:12px 14px; border-radius:10px; font-size:13.5px; margin-bottom:14px; }
    .notice-info { background:#F2FCFD; color:#2C7C96; }
    .notice-warn { background:#FFF8EC; color:#8A5D05; }
    .notice-danger { background:#FFF0F0; color:#A33A36; }

    /* Scrollable modals whose header/body/footer are wrapped in a <form>:
       keep header + footer (buttons) visible, scroll only the body */
    .modal-dialog-scrollable .modal-content > form { display:flex; flex-direction:column; min-height:0; max-height:100%; overflow:hidden; }
    .modal-dialog-scrollable .modal-content > form > .modal-body { overflow-y:auto; }

    /* ===== Route builder ===== */
    .b-head { display:flex; justify-content:space-between; align-items:center; color:#17253A; font-size:15px; font-weight:700; margin:6px 0 10px; }
    .b-list { list-style:none; margin:0; padding:0; }
    .b-item { display:flex; align-items:center; gap:12px; padding:11px 14px; border:1px solid #E7EBEF; border-radius:12px; margin-bottom:8px; background:#FFFFFF; }
    .b-no { width:30px; height:30px; flex-shrink:0; display:flex; align-items:center; justify-content:center; border-radius:50%; background:#E8F9FB; color:#087F8E; font-weight:700; font-size:13.5px; }
    .b-item:first-child .b-no, .b-item:last-child .b-no { background:#17253A; color:#FFFFFF; }
    .b-name { flex:1; color:#17253A; font-size:15px; font-weight:600; }
    .b-name small { color:#8994A5; font-weight:500; font-size:12.5px; margin-left:6px; }
    .b-lock { color:#C98A06; margin-left:6px; }
    .b-actions { display:flex; gap:6px; }
    .b-btn { width:34px; height:34px; border-radius:8px; border:1px solid #E7EBEF; background:#FFFFFF; color:#4B5A70; display:inline-flex; align-items:center; justify-content:center; }
    .b-btn:hover:not(:disabled) { background:#F5F7F9; }
    .b-btn.remove { color:#D9534F; }
    .b-btn:disabled { opacity:.35; cursor:not-allowed; }
    .b-empty { padding:26px; text-align:center; color:#8994A5; border:1px dashed #DCE2E8; border-radius:12px; font-size:14px; }

    /* ===== Apply to many ===== */
    .apply-route { padding:12px 14px; background:#F5F7F9; border-radius:10px; font-size:14px; color:#17253A; margin-bottom:14px; line-height:1.7; }
    .apply-tools { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
    .apply-tools .form-control { flex:1 1 220px; min-height:40px !important; }
    .apply-list { max-height:360px; overflow-y:auto; border:1px solid #E7EBEF; border-radius:12px; }
    .apply-row { display:flex; align-items:flex-start; gap:12px; padding:11px 14px; border-bottom:1px solid #EEF1F4; cursor:pointer; margin:0; }
    .apply-row:last-child { border-bottom:none; }
    .apply-row:hover { background:#FAFCFD; }
    .apply-row.is-disabled { opacity:.5; cursor:not-allowed; }
    .apply-row input { width:18px; height:18px; margin-top:3px; accent-color:#08BBD0; }
    .apply-label { color:#17253A; font-weight:700; font-size:14.5px; }
    .apply-sub { color:#8994A5; font-size:13px; }
    .apply-count { color:#4B5A70; font-size:14px; font-weight:600; margin-right:auto; }

    /* ===== Stop map ===== */
    #stopMap { width:100%; height:430px; border-radius:12px; border:1px solid #E7EBEF; z-index:1; }
    .stop-side { display:flex; flex-direction:column; gap:18px; }
    .map-tip { color:#8994A5; font-size:12.5px; margin-top:8px; }
    .map-search { display:flex; gap:10px; }
    .map-search .form-control { flex:1; }
    .search-results { margin-top:10px; border:1px solid #E7EBEF; border-radius:10px; overflow-y:auto; max-height:220px; display:none; }
    .search-result-item { width:100%; text-align:left; background:#FFFFFF; border:none; border-bottom:1px solid #EEF1F4; padding:11px 13px; color:#4B5A70; font-size:13.5px; }
    .search-result-item:last-child { border-bottom:none; }
    .search-result-item:hover { background:#F5F7F9; }
    .search-status { display:none; font-size:13px; margin-top:8px; }
    .search-status.error { color:#D9534F; }
    .search-status.success { color:#2C7C96; }
    .used-list { margin:8px 0 0; padding-left:20px; }

    @media (max-width: 991px) {
        .sum-grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
        #stopMap { height:280px; }
    }
    @media (max-width: 767px) {
        .sr-card { padding:20px; }
        .sr-header { flex-direction:column; align-items:flex-start; }
        .sr-filters .form-select { flex:1 1 100%; }
        .map-search { flex-direction:column; }
    }
</style>
@endpush


@section('content')

@php
    $stopErrors = $errors->addStop->any() ? $errors->addStop : $errors->editStop;

    $cards = [
        'all' => ['label' => 'All Schedules', 'icon' => 'bi-calendar3', 'tone' => 'ic-blue'],
        'with' => ['label' => 'With Route', 'icon' => 'bi-signpost-split', 'tone' => 'ic-cyan'],
        'nostops' => ['label' => 'Needs Stops', 'icon' => 'bi-exclamation-octagon', 'tone' => 'ic-red'],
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

        {{-- Tabs --}}
        <div class="sr-tabs">
            <button type="button" class="tab-link {{ $tab === 'schedules' ? 'active' : '' }}" data-tab="schedules">
                <i class="bi bi-signpost-split"></i> Schedule Routes
                <span class="count">{{ $summary['all'] }}</span>
            </button>
            <button type="button" class="tab-link {{ $tab === 'stops' ? 'active' : '' }}" data-tab="stops">
                <i class="bi bi-geo-alt"></i> Stops
                <span class="count">{{ $summary['stops'] }}</span>
            </button>
        </div>


        {{-- ======================= SCHEDULE ROUTES TAB ======================= --}}
        <div class="tab-pane-sr {{ $tab === 'schedules' ? 'active' : '' }}" id="pane-schedules">

            <div class="sr-header">
                <div>
                    <h4>Schedule Routes</h4>
                    <p>The ordered stops each schedule passes. Build a route once, then apply it to other schedules.</p>
                </div>
            </div>

            <div class="sum-grid">
                @foreach ($cards as $key => $card)
                    <a
                        href="{{ route('bus-routes.index', array_filter(['q' => $search, 'day' => $day, 'filter' => $key === 'all' ? null : $key])) }}"
                        class="sum-card {{ $filter === $key ? 'is-current' : '' }}"
                    >
                        <div class="sum-icon {{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="sum-label">{{ $card['label'] }}</div>
                            <div class="sum-value">{{ $summary[$key] }}</div>
                        </div>
                    </a>
                @endforeach

                <a href="{{ route('bus-routes.index', ['tab' => 'stops']) }}" class="sum-card" data-tab-link="stops">
                    <div class="sum-icon ic-amber"><i class="bi bi-geo-alt"></i></div>
                    <div>
                        <div class="sum-label">Stops Registered</div>
                        <div class="sum-value">{{ $summary['stops'] }}</div>
                    </div>
                </a>
            </div>

            <form method="GET" action="{{ route('bus-routes.index') }}" class="sr-filters">
                @if ($filter !== 'all')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif

                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Search schedules passing a stop, e.g. PAP">
                </div>

                <select name="day" class="form-select">
                    <option value="">All days</option>
                    @foreach ($days as $d)
                        <option value="{{ $d }}" @selected($day === $d)>{{ $d }}{{ $d === $today ? ' (today)' : '' }}</option>
                    @endforeach
                </select>

                <button type="submit" class="btn-sr btn-sr-primary"><i class="bi bi-funnel"></i> Search</button>

                @if ($search !== '' || $day || $filter !== 'all')
                    <a href="{{ route('bus-routes.index') }}" class="btn-sr btn-sr-light">Reset</a>
                @endif
            </form>

            @if ($schedules->count() > 0)

                <div class="result-note">
                    Showing {{ $schedules->firstItem() }}–{{ $schedules->lastItem() }} of {{ $schedules->total() }} schedule(s)
                </div>

                <div class="sr-table-wrap">
                    <table class="sr-table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Route</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($schedules as $schedule)
                                @php $info = $scheduleData[$schedule->ScheduleID]; @endphp
                                <tr>
                                    <td>
                                        <span class="day-name">{{ $schedule->Day }}</span>
                                        @if ($schedule->Day === $today)
                                            <span class="badge-sr b-today">Today</span>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="time-display">
                                            <i class="bi bi-clock"></i>
                                            {{ $schedule->StartTime?->format('H:i') }} – {{ $schedule->EndTime?->format('H:i') }}
                                        </span>
                                    </td>

                                    <td>
                                        @if ($schedule->stops_count === 0)
                                            <span class="badge-sr b-nostops"><i class="bi bi-exclamation-octagon"></i> No stops yet</span>
                                        @elseif ($schedule->stops_count === 1)
                                            <span class="badge-sr b-onestop"><i class="bi bi-exclamation-triangle"></i> Only 1 stop</span>
                                            <div class="route-count mt-1">{{ $info['stops'][0]['name'] ?? '' }}</div>
                                        @else
                                            <div class="route-line">
                                                @foreach ($info['stops'] as $stop)
                                                    {{ $stop['name'] }}@if (! $loop->last)<span class="arrow">→</span>@endif
                                                @endforeach
                                            </div>
                                            <div class="route-count">{{ $schedule->stops_count }} stops</div>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="status-stack">
                                            @if ($schedule->Status === 'Active')
                                                <span class="badge-sr b-active"><span class="dot"></span>Active</span>
                                            @else
                                                <span class="badge-sr b-inactive"><span class="dot"></span>{{ $schedule->Status }}</span>
                                            @endif

                                            @if ($info['running'])
                                                <span class="badge-sr b-running"><i class="bi bi-broadcast"></i> Running</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="action-btn action-route" title="Edit route" data-action="builder" data-id="{{ $schedule->ScheduleID }}">
                                                <i class="bi bi-signpost-split"></i>
                                            </button>
                                            <button
                                                type="button"
                                                class="action-btn action-apply"
                                                title="{{ $schedule->stops_count >= 2 ? 'Apply this route to other schedules' : 'Add at least 2 stops first' }}"
                                                data-action="apply"
                                                data-id="{{ $schedule->ScheduleID }}"
                                                @disabled($schedule->stops_count < 2)
                                            >
                                                <i class="bi bi-copy"></i>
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
                    <i class="bi bi-signpost-split"></i>
                    @if ($search !== '' || $day || $filter !== 'all')
                        <h5>No schedules match your search</h5>
                        <p>Try another stop name or reset the filters.</p>
                    @else
                        <h5>No schedules yet</h5>
                        <p>Create or import schedules in Manage Bus Schedule first.</p>
                    @endif
                </div>

            @endif
        </div>


        {{-- ======================= STOPS TAB ======================= --}}
        <div class="tab-pane-sr {{ $tab === 'stops' ? 'active' : '' }}" id="pane-stops">

            <div class="sr-header">
                <div>
                    <h4>Stops</h4>
                    <p>Bus stops with their map location. Names must be unique; they are also used by the Excel import.</p>
                </div>

                <button type="button" class="btn-sr btn-sr-primary" id="addStopBtn">
                    <i class="bi bi-plus-lg"></i> Add Stop
                </button>
            </div>

            @if ($stops->count() > 0)
                <div class="sr-table-wrap">
                    <table class="sr-table">
                        <thead>
                            <tr>
                                <th>Stop</th>
                                <th>Location</th>
                                <th>Used In</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($stops as $stop)
                                @php $usedCount = count($stopData[$stop->RouteID]['usedBy']); @endphp
                                <tr>
                                    <td><span class="stop-name">{{ $stop->RouteName }}</span></td>

                                    <td>
                                        <a
                                            class="coord"
                                            href="https://www.openstreetmap.org/?mlat={{ $stop->Latitude }}&mlon={{ $stop->Longitude }}#map=18/{{ $stop->Latitude }}/{{ $stop->Longitude }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Open in OpenStreetMap"
                                        >
                                            <i class="bi bi-geo-alt-fill me-1" style="color:#08BBD0;"></i>{{ $stop->Latitude }}, {{ $stop->Longitude }}
                                        </a>
                                    </td>

                                    <td>
                                        @if ($usedCount > 0)
                                            <span class="badge-sr b-used">{{ $usedCount }} {{ Str::plural('schedule', $usedCount) }}</span>
                                        @else
                                            <span class="badge-sr b-unused">Not used</span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="action-btn action-route" title="Edit stop" data-action="edit-stop" data-id="{{ $stop->RouteID }}">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="action-btn action-delete" title="Delete stop" data-action="delete-stop" data-id="{{ $stop->RouteID }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="bi bi-geo-alt"></i>
                    <h5>No stops yet</h5>
                    <p>Add your first bus stop to start building routes.</p>
                </div>
            @endif
        </div>

    </div>
</div>


{{-- ================= ROUTE BUILDER MODAL ================= --}}
<div class="modal fade" id="builderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sr-modal">
            <form method="POST" action="" id="builderForm">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Edit Route</h5>
                        <p class="modal-sub" id="builderSub"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div id="builderNotice"></div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-7">
                            <label class="form-label" for="builderAddSelect">Add a stop</label>
                            <div class="d-flex gap-2">
                                <select id="builderAddSelect" class="form-select">
                                    <option value="">Select stop</option>
                                    @foreach ($stops as $stop)
                                        <option value="{{ $stop->RouteID }}">{{ $stop->RouteName }}</option>
                                    @endforeach
                                </select>
                                <button type="button" id="builderAddBtn" class="btn-sr btn-sr-primary"><i class="bi bi-plus-lg"></i> Add</button>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="builderCopySelect">Copy from another schedule</label>
                            <select id="builderCopySelect" class="form-select"></select>
                        </div>
                    </div>

                    <div class="b-head">
                        <span>Stops in order</span>
                        <span class="route-count" id="builderCount"></span>
                    </div>

                    <ol class="b-list" id="builderList"></ol>

                    <div id="builderInputs"></div>

                    <div class="form-help">
                        <i class="bi bi-info-circle me-1"></i>The first stop is the departure point and the last stop is the final destination.
                        <i class="bi bi-lock-fill b-lock"></i> = used by past trips, can be moved but not removed.
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary" id="builderSave"><i class="bi bi-check-lg"></i> Save Route</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= APPLY TO MANY MODAL ================= --}}
<div class="modal fade" id="applyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sr-modal">
            <form method="POST" action="{{ route('bus-routes.apply') }}" id="applyForm">
                @csrf
                <input type="hidden" name="source_id" id="applySource">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Apply Route to Other Schedules</h5>
                        <p class="modal-sub" id="applySub"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="apply-route" id="applyRoute"></div>

                    <div class="apply-tools">
                        <input type="text" id="applySearch" class="form-control" placeholder="Filter, e.g. Monday or 07:15">
                        <button type="button" class="btn-sr btn-sr-light btn-sr-sm" id="applyNeeds">Select needing stops</button>
                        <button type="button" class="btn-sr btn-sr-light btn-sr-sm" id="applySameTime">Select same start time</button>
                        <button type="button" class="btn-sr btn-sr-light btn-sr-sm" id="applyClear">Clear</button>
                    </div>

                    <div class="apply-list" id="applyList"></div>

                    <div class="notice notice-warn mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        The selected schedules' current stops will be <strong>replaced</strong> by this route.
                        Schedules running now, or that would lose a stop used by past trips, are skipped and listed after saving.
                    </div>
                </div>

                <div class="modal-footer">
                    <span class="apply-count" id="applyCount">0 selected</span>
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary" id="applySubmit" disabled><i class="bi bi-copy"></i> Apply Route</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= STOP ADD / EDIT MODAL ================= --}}
<div class="modal fade" id="stopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content sr-modal">
            <form method="POST" action="{{ route('bus-routes.routes.store') }}" id="stopForm">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="stopMethod" disabled>
                <input type="hidden" name="edit_stop_id" id="editStopId">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="stopTitle">Add Stop</h5>
                        <p class="modal-sub">Search for a place, then click or drag the marker to the exact stop point.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-4">

                        {{-- Left: fields --}}
                        <div class="col-lg-5">
                            <div class="stop-side">

                                <div>
                                    <label for="stopName" class="form-label">Stop Name <span class="required">*</span></label>
                                    <input
                                        type="text"
                                        id="stopName"
                                        name="RouteName"
                                        class="form-control {{ $stopErrors->has('RouteName') ? 'is-invalid' : '' }}"
                                        placeholder="e.g. FTKMA"
                                        maxlength="255"
                                        required
                                    >
                                    @if ($stopErrors->has('RouteName'))
                                        <div class="form-error">{{ $stopErrors->first('RouteName') }}</div>
                                    @endif
                                    <div class="form-help">Use the same short name as the timetable (e.g. PAP, DHUAM) so the Excel import can match it.</div>
                                </div>

                                <div>
                                    <label for="locationSearch" class="form-label">Search Location</label>
                                    <div class="map-search">
                                        <input type="text" id="locationSearch" class="form-control" placeholder="e.g. Masjid UMPSA Pekan">
                                        <button type="button" id="searchLocationButton" class="btn-sr btn-sr-primary"><i class="bi bi-search"></i> Search</button>
                                    </div>
                                    <div id="searchStatus" class="search-status"></div>
                                    <div id="searchResults" class="search-results"></div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-6">
                                        <label for="stopLat" class="form-label">Latitude <span class="required">*</span></label>
                                        <input type="number" step="any" min="-90" max="90" id="stopLat" name="Latitude"
                                               class="form-control {{ $stopErrors->has('Latitude') ? 'is-invalid' : '' }}" placeholder="Click the map" required>
                                        @if ($stopErrors->has('Latitude'))
                                            <div class="form-error">{{ $stopErrors->first('Latitude') }}</div>
                                        @endif
                                    </div>
                                    <div class="col-6">
                                        <label for="stopLng" class="form-label">Longitude <span class="required">*</span></label>
                                        <input type="number" step="any" min="-180" max="180" id="stopLng" name="Longitude"
                                               class="form-control {{ $stopErrors->has('Longitude') ? 'is-invalid' : '' }}" placeholder="Click the map" required>
                                        @if ($stopErrors->has('Longitude'))
                                            <div class="form-error">{{ $stopErrors->first('Longitude') }}</div>
                                        @endif
                                    </div>
                                </div>

                            </div>
                        </div>

                        {{-- Right: map --}}
                        <div class="col-lg-7">
                            <div id="stopMap"></div>
                            <div class="map-tip">
                                <i class="bi bi-info-circle me-1"></i>Click on the map to place the stop. Drag the marker to fine-tune it.
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-primary" id="stopSubmit"><i class="bi bi-check-lg"></i> Save Stop</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ================= DELETE STOP MODAL ================= --}}
<div class="modal fade" id="deleteStopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sr-modal">
            <form method="POST" action="" id="deleteStopForm">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title">Delete Stop</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body" id="deleteStopBody"></div>

                <div class="modal-footer">
                    <button type="button" class="btn-sr btn-sr-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-sr btn-sr-danger" id="deleteStopSubmit"><i class="bi bi-trash"></i> Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const SCHEDULES = @json($scheduleData);
    const ORDER = @json($scheduleOrder);
    const STOPS = @json($stopData);
    const STOP_OLD = @json($stopOld);
    const OPEN_EDIT = @json($openEdit);
    const SAVE_URL = @json(route('bus-routes.stops.save', '__ID__'));
    const STORE_STOP_URL = @json(route('bus-routes.routes.store'));
    const SEARCH_URL = @json(route('bus-routes.search-location'));

    const $ = id => document.getElementById(id);
    const modal = id => bootstrap.Modal.getOrCreateInstance($(id));

    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const routeText = stops => stops.length
        ? stops.map(s => esc(s.name)).join(' <span style="color:#08BBD0">→</span> ')
        : '<span class="muted">No stops</span>';


    /* ================= Tabs ================= */

    function showTab(name) {
        document.querySelectorAll('.tab-link').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
        document.querySelectorAll('.tab-pane-sr').forEach(p => p.classList.toggle('active', p.id === 'pane-' + name));

        const url = new URL(window.location);
        if (name === 'stops') {
            url.searchParams.set('tab', 'stops');
        } else {
            url.searchParams.delete('tab');
        }
        window.history.replaceState({}, '', url);
    }

    document.querySelectorAll('.tab-link').forEach(b => b.addEventListener('click', () => showTab(b.dataset.tab)));

    document.querySelectorAll('[data-tab-link]').forEach(a => a.addEventListener('click', function (e) {
        e.preventDefault();
        showTab(this.dataset.tabLink);
    }));


    /* ================= Route builder ================= */

    let builder = { id: null, items: [], lockedIds: [] };

    function renderBuilder() {
        const s = SCHEDULES[builder.id];
        const list = $('builderList');

        if (!builder.items.length) {
            list.innerHTML = '<li class="b-empty">No stops yet. Add stops above or copy from another schedule.</li>';
        } else {
            list.innerHTML = builder.items.map((item, i) => {
                const role = i === 0 ? '<small>Departure</small>' : (i === builder.items.length - 1 ? '<small>Final stop</small>' : '');

                return '<li class="b-item">'
                    + '<span class="b-no">' + (i + 1) + '</span>'
                    + '<span class="b-name">' + esc(item.name) + role
                    + (item.locked ? '<i class="bi bi-lock-fill b-lock" title="Used by past trips"></i>' : '') + '</span>'
                    + '<span class="b-actions">'
                    + '<button type="button" class="b-btn" data-move="-1" data-i="' + i + '" ' + (i === 0 ? 'disabled' : '') + ' title="Move up"><i class="bi bi-arrow-up"></i></button>'
                    + '<button type="button" class="b-btn" data-move="1" data-i="' + i + '" ' + (i === builder.items.length - 1 ? 'disabled' : '') + ' title="Move down"><i class="bi bi-arrow-down"></i></button>'
                    + '<button type="button" class="b-btn remove" data-remove="1" data-i="' + i + '" ' + (item.locked ? 'disabled' : '') + ' title="' + (item.locked ? 'Used by past trips' : 'Remove') + '"><i class="bi bi-x-lg"></i></button>'
                    + '</span></li>';
            }).join('');
        }

        const count = builder.items.length;
        $('builderCount').textContent = count + ' stop' + (count === 1 ? '' : 's') + (count < 2 ? ' · at least 2 needed' : '');
        $('builderSave').disabled = count < 2 || s.running;
    }

    function setNotice(html, type) {
        $('builderNotice').innerHTML = html ? '<div class="notice notice-' + type + '">' + html + '</div>' : '';
    }

    function openBuilder(id) {
        const s = SCHEDULES[id];
        if (!s) return;

        builder = {
            id: id,
            items: s.stops.map(st => ({ routeId: st.routeId, name: st.name, locked: st.locked })),
            lockedIds: s.stops.filter(st => st.locked).map(st => st.routeId),
        };

        $('builderForm').action = SAVE_URL.replace('__ID__', id);
        $('builderSub').textContent = s.label + ' · ' + s.status;
        $('builderAddSelect').value = '';

        // Copy-from list: other schedules with at least 2 stops
        const copy = $('builderCopySelect');
        copy.innerHTML = '<option value="">Select schedule</option>';
        ORDER.forEach(otherId => {
            const o = SCHEDULES[otherId];
            if (otherId === id || o.stops.length < 2) return;
            const opt = new Option(o.label + ' (' + o.stops[0].name + ' → ' + o.stops[o.stops.length - 1].name + ')', otherId);
            copy.appendChild(opt);
        });

        if (s.running) {
            setNotice('<i class="bi bi-broadcast me-1"></i>A trip is running on this schedule right now. The route can be changed after the trip is completed.', 'danger');
        } else if (s.hasHistory) {
            setNotice('<i class="bi bi-info-circle me-1"></i>This schedule has trip history. Stops marked with a lock were used by past trips and cannot be removed.', 'info');
        } else {
            setNotice('', '');
        }

        renderBuilder();
        modal('builderModal').show();
    }

    $('builderList').addEventListener('click', function (e) {
        const btn = e.target.closest('button');
        if (!btn || btn.disabled) return;

        const i = Number(btn.dataset.i);

        if (btn.dataset.move) {
            const j = i + Number(btn.dataset.move);
            [builder.items[i], builder.items[j]] = [builder.items[j], builder.items[i]];
        } else if (btn.dataset.remove) {
            builder.items.splice(i, 1);
        }

        renderBuilder();
    });

    $('builderAddBtn').addEventListener('click', function () {
        const select = $('builderAddSelect');
        const routeId = Number(select.value);

        if (!routeId) return;

        const last = builder.items[builder.items.length - 1];

        if (last && last.routeId === routeId) {
            setNotice('<i class="bi bi-exclamation-triangle me-1"></i>The same stop cannot appear twice in a row.', 'warn');
            return;
        }

        builder.items.push({ routeId: routeId, name: STOPS[routeId].name, locked: false });
        select.value = '';
        renderBuilder();
    });

    $('builderCopySelect').addEventListener('change', function () {
        const source = SCHEDULES[this.value];
        if (!source) return;

        const pool = builder.lockedIds.slice();

        builder.items = source.stops.map(st => {
            const k = pool.indexOf(st.routeId);
            if (k !== -1) pool.splice(k, 1);
            return { routeId: st.routeId, name: st.name, locked: k !== -1 };
        });

        if (pool.length) {
            const names = pool.map(id => STOPS[id] ? STOPS[id].name : 'a stop').join(', ');
            setNotice('<i class="bi bi-exclamation-triangle me-1"></i>The copied route does not include ' + esc(names)
                + ', which past trips used. Saving will be blocked unless you add it back.', 'warn');
        } else if (!SCHEDULES[builder.id].running) {
            setNotice('<i class="bi bi-check-circle me-1"></i>Copied ' + source.stops.length + ' stops from ' + esc(source.label) + '. Review and click Save Route.', 'info');
        }

        this.value = '';
        renderBuilder();
    });

    $('builderForm').addEventListener('submit', function () {
        $('builderInputs').innerHTML = builder.items
            .map(item => '<input type="hidden" name="stops[]" value="' + item.routeId + '">')
            .join('');
    });


    /* ================= Apply to many ================= */

    let applySourceId = null;

    function updateApplyCount() {
        const n = $('applyList').querySelectorAll('input:checked').length;
        $('applyCount').textContent = n + ' selected';
        $('applySubmit').disabled = n === 0;
    }

    function openApply(id) {
        const s = SCHEDULES[id];
        if (!s || s.stops.length < 2) return;

        applySourceId = id;
        $('applySource').value = id;
        $('applySub').textContent = 'From ' + s.label;
        $('applyRoute').innerHTML = '<strong>Route (' + s.stops.length + ' stops):</strong> ' + routeText(s.stops);
        $('applySearch').value = '';

        $('applyList').innerHTML = ORDER.filter(otherId => otherId !== id).map(otherId => {
            const o = SCHEDULES[otherId];
            const chips = (o.running ? ' <span class="badge-sr b-running" style="padding:2px 8px;font-size:12px;">Running</span>' : '')
                + (o.status !== 'Active' ? ' <span class="badge-sr b-inactive" style="padding:2px 8px;font-size:12px;">Inactive</span>' : '');
            const current = o.stops.length
                ? o.stops.length + ' stops: ' + routeText(o.stops)
                : '<span style="color:#C0392B;font-weight:600;">No stops yet</span>';

            return '<label class="apply-row' + (o.running ? ' is-disabled' : '') + '" data-text="' + esc((o.label).toLowerCase()) + '">'
                + '<input type="checkbox" name="targets[]" value="' + otherId + '" ' + (o.running ? 'disabled' : '') + '>'
                + '<span><span class="apply-label">' + esc(o.label) + '</span>' + chips
                + '<div class="apply-sub">' + current + '</div></span></label>';
        }).join('') || '<div class="p-3 muted">There are no other schedules.</div>';

        updateApplyCount();
        modal('applyModal').show();
    }

    $('applyList').addEventListener('change', updateApplyCount);

    $('applySearch').addEventListener('input', function () {
        const term = this.value.trim().toLowerCase();
        $('applyList').querySelectorAll('.apply-row').forEach(row => {
            row.style.display = !term || row.dataset.text.includes(term) ? '' : 'none';
        });
    });

    function selectWhere(test) {
        $('applyList').querySelectorAll('input[type="checkbox"]').forEach(box => {
            if (!box.disabled && box.closest('.apply-row').style.display !== 'none' && test(SCHEDULES[box.value])) {
                box.checked = true;
            }
        });
        updateApplyCount();
    }

    $('applyNeeds').addEventListener('click', () => selectWhere(o => o.stops.length < 2));
    $('applySameTime').addEventListener('click', () => selectWhere(o => o.start === SCHEDULES[applySourceId].start));
    $('applyClear').addEventListener('click', function () {
        $('applyList').querySelectorAll('input[type="checkbox"]').forEach(box => box.checked = false);
        updateApplyCount();
    });


    /* ================= Stop modal + map ================= */

    const DEFAULT_CENTER = [3.5449, 103.4260];
    let map = null;
    let marker = null;

    const latInput = $('stopLat');
    const lngInput = $('stopLng');

    function ensureMap() {
        if (map) return;

        map = L.map('stopMap').setView(DEFAULT_CENTER, 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        map.on('click', e => setPoint(e.latlng.lat, e.latlng.lng, false));
    }

    function setPoint(lat, lng, recenter) {
        lat = Number(lat);
        lng = Number(lng);

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const p = marker.getLatLng();
                latInput.value = p.lat.toFixed(7);
                lngInput.value = p.lng.toFixed(7);
            });
        }

        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);

        if (recenter) {
            map.setView([lat, lng], 18);
        }
    }

    function clearPoint() {
        if (marker) {
            map.removeLayer(marker);
            marker = null;
        }
    }

    [latInput, lngInput].forEach(input => input.addEventListener('change', () => {
        if (latInput.value !== '' && lngInput.value !== '') {
            setPoint(latInput.value, lngInput.value, true);
        }
    }));

    let pendingPoint = null;

    function openStop(data, keepErrors) {
        const form = $('stopForm');

        if (!keepErrors) {
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('.form-error').forEach(el => el.remove());
        }

        const editing = data.mode === 'edit';

        form.action = data.action;
        $('stopMethod').disabled = !editing;
        $('editStopId').value = editing ? data.id : '';
        $('stopTitle').textContent = editing ? 'Edit Stop' : 'Add Stop';
        $('stopName').value = data.name ?? '';
        latInput.value = data.lat ?? '';
        lngInput.value = data.lng ?? '';
        $('locationSearch').value = '';
        clearSearch();

        pendingPoint = (data.lat !== null && data.lat !== '' && data.lat !== undefined) ? [data.lat, data.lng] : null;

        modal('stopModal').show();
    }

    $('stopModal').addEventListener('shown.bs.modal', function () {
        ensureMap();
        map.invalidateSize();
        clearPoint();

        if (pendingPoint) {
            setPoint(pendingPoint[0], pendingPoint[1], true);
        } else {
            map.setView(DEFAULT_CENTER, 15);
        }
    });

    $('addStopBtn').addEventListener('click', () => openStop({ mode: 'add', action: STORE_STOP_URL, name: '', lat: '', lng: '' }, false));

    $('stopForm').addEventListener('submit', function (e) {
        if (latInput.value === '' || lngInput.value === '') {
            e.preventDefault();
            showStatus('Please search for a location or click on the map before saving.', 'error');
        }
    });

    /* Location search */

    const searchInput = $('locationSearch');
    const searchButton = $('searchLocationButton');
    const searchResults = $('searchResults');
    const searchStatus = $('searchStatus');

    function clearSearch() {
        searchResults.innerHTML = '';
        searchResults.style.display = 'none';
        searchStatus.style.display = 'none';
    }

    function showStatus(message, type) {
        searchStatus.textContent = message;
        searchStatus.className = 'search-status ' + type;
        searchStatus.style.display = 'block';
    }

    async function searchLocation() {
        const query = searchInput.value.trim();

        if (!query) {
            showStatus('Please enter a location to search.', 'error');
            return;
        }

        searchButton.disabled = true;
        searchButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Searching...';
        clearSearch();

        try {
            const response = await fetch(SEARCH_URL + '?query=' + encodeURIComponent(query), {
                headers: { 'Accept': 'application/json' },
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to search for the location.');
            }

            if (!data.results.length) {
                showStatus('No matching locations were found. Try a different search, or click on the map.', 'error');
                return;
            }

            searchResults.style.display = 'block';

            data.results.forEach(result => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'search-result-item';
                button.textContent = result.display_name;

                button.addEventListener('click', () => {
                    setPoint(result.latitude, result.longitude, true);
                    clearSearch();
                    showStatus('Location selected. Drag the marker or click the map to adjust the exact point.', 'success');
                });

                searchResults.appendChild(button);
            });

            showStatus('Select a result, or click directly on the map.', 'success');
        } catch (error) {
            showStatus(error.message || 'Unable to search for the location.', 'error');
        } finally {
            searchButton.disabled = false;
            searchButton.innerHTML = '<i class="bi bi-search"></i> Search';
        }
    }

    searchButton.addEventListener('click', searchLocation);
    searchInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchLocation();
        }
    });


    /* ================= Delete stop ================= */

    function openDeleteStop(id) {
        const s = STOPS[id];
        if (!s) return;

        let html = '<p class="mb-1" style="color:#17253A;font-size:17px;font-weight:700;">' + esc(s.name) + '</p>';

        if (s.usedBy.length) {
            const shown = s.usedBy.slice(0, 8).map(l => '<li>' + esc(l) + '</li>').join('');
            const more = s.usedBy.length > 8 ? '<li>and ' + (s.usedBy.length - 8) + ' more</li>' : '';

            html += '<div class="notice notice-danger mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>'
                + 'This stop is used by ' + s.usedBy.length + ' schedule(s), so it cannot be deleted. '
                + 'Remove it from their routes first.<ul class="used-list">' + shown + more + '</ul></div>';
        } else {
            html += '<div class="notice notice-warn mt-3 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>'
                + 'No schedule uses this stop. It will be deleted permanently.</div>';
        }

        $('deleteStopBody').innerHTML = html;
        $('deleteStopForm').action = s.deleteUrl;
        $('deleteStopSubmit').classList.toggle('d-none', s.usedBy.length > 0);

        modal('deleteStopModal').show();
    }


    /* ================= Row buttons ================= */

    document.querySelectorAll('[data-action]').forEach(btn => btn.addEventListener('click', function () {
        const id = Number(this.dataset.id);

        switch (this.dataset.action) {
            case 'builder': openBuilder(id); break;
            case 'apply': openApply(id); break;
            case 'edit-stop':
                openStop({ mode: 'edit', id: id, action: STOPS[id].updateUrl, name: STOPS[id].name, lat: STOPS[id].lat, lng: STOPS[id].lng }, false);
                break;
            case 'delete-stop': openDeleteStop(id); break;
        }
    }));


    /* ================= Reopen after errors / deep links ================= */

    if (STOP_OLD) {
        showTab('stops');
        openStop(STOP_OLD, true);
    } else if (OPEN_EDIT && SCHEDULES[OPEN_EDIT]) {
        showTab('schedules');
        openBuilder(OPEN_EDIT);
    }
});
</script>
@endpush