@extends('layouts.admin')

@section('title', 'Dashboard')

@section('page-title', 'Dashboard Overview')


@section('content')

    {{-- ==========================================================
         HEADER
    =========================================================== --}}

    <div class="db-header">

        <div>
            <h2 class="db-heading">
                Welcome back, {{ Auth::user()->UserName }}
            </h2>

            <p class="db-subtitle mb-0">
                <i class="bi bi-calendar3"></i>
                {{ $now->format('l, j M Y') }}
                <span class="db-dot-sep">·</span>
                Updated {{ $now->format('h:i A') }}
                <span class="db-dot-sep">·</span>
                Refreshes every minute
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn db-btn-refresh">
            <i class="bi bi-arrow-clockwise"></i>
            Refresh
        </a>

    </div>


    {{-- Flash messages (End trip) --}}
    @foreach (['success' => 'alert-success', 'warning' => 'alert-warning', 'error' => 'alert-danger'] as $key => $class)
        @if (session($key))
            <div class="alert {{ $class }} alert-dismissible fade show" role="alert">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach

    {{-- ==========================================================
         NEEDS ATTENTION
    =========================================================== --}}

    @if (count($attention))

        <div class="db-attention">

            <span class="db-attention-title">
                <i class="bi bi-exclamation-circle"></i>
                Needs attention
            </span>

            @foreach ($attention as $item)
                <a href="{{ $item['url'] }}" class="db-attention-chip">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <strong>{{ $item['count'] }}</strong>
                    {{ $item['label'] }}
                    <i class="bi bi-chevron-right db-chip-arrow"></i>
                </a>
            @endforeach

        </div>

    @endif


    {{-- ==========================================================
         TODAY'S KPI CARDS
    =========================================================== --}}

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">

        {{-- Trips Today --}}
        <div class="col">
            <a href="{{ route('reports-feedback.trips') }}" class="db-card db-kpi">
                <div class="db-kpi-top">
                    <span class="db-kpi-icon db-icon-cyan"><i class="bi bi-signpost-split"></i></span>
                    <span class="db-kpi-tag">Today</span>
                </div>
                <div class="db-kpi-number">{{ number_format($kpi['trips_total']) }}</div>
                <div class="db-kpi-label">Trips Today</div>
                <div class="db-kpi-meta">
                    {{ $kpi['trips_completed'] }} completed · {{ $kpi['trips_running'] }} running
                </div>
            </a>
        </div>

        {{-- On Trip Now --}}
        <div class="col">
            <a href="#live-now" class="db-card db-kpi">
                <div class="db-kpi-top">
                    <span class="db-kpi-icon db-icon-green"><i class="bi bi-bus-front-fill"></i></span>
                    <span class="db-kpi-tag db-kpi-tag-live"><span class="db-live-dot"></span> Now</span>
                </div>
                <div class="db-kpi-number">
                    {{ $kpi['buses_on_trip'] }}
                    <span class="db-kpi-of">/ {{ $kpi['buses_in_service'] }}</span>
                </div>
                <div class="db-kpi-label">Buses On Trip Now</div>
                <div class="db-kpi-meta">Out of the buses In Service</div>
            </a>
        </div>

        {{-- Student Boardings --}}
        <div class="col">
            <a href="{{ route('reports-feedback.trips') }}" class="db-card db-kpi">
                <div class="db-kpi-top">
                    <span class="db-kpi-icon db-icon-blue"><i class="bi bi-people"></i></span>
                    <span class="db-kpi-tag">Today</span>
                </div>
                <div class="db-kpi-number">{{ number_format($kpi['boardings']) }}</div>
                <div class="db-kpi-label">Student Boardings</div>
                <div class="db-kpi-meta">Unique students on today's trips</div>
            </a>
        </div>

        {{-- Average Rating --}}
        <div class="col">
            <a href="{{ route('reports-feedback.index', ['filter' => 'rated']) }}" class="db-card db-kpi">
                <div class="db-kpi-top">
                    <span class="db-kpi-icon db-icon-amber"><i class="bi bi-star-fill"></i></span>
                    <span class="db-kpi-tag">Today</span>
                </div>
                <div class="db-kpi-number">
                    @if ($kpi['avg_today'] !== null)
                        <i class="bi bi-star-fill db-star"></i> {{ $kpi['avg_today'] }}
                    @else
                        —
                    @endif
                </div>
                <div class="db-kpi-label">Average Rating</div>
                <div class="db-kpi-meta">
                    {{ $kpi['rating_count'] > 0 ? $kpi['rating_count'] . ' rating(s) today' : 'No ratings today' }}
                    <br>
                    Last 7 days:
                    @if ($kpi['avg_week'] !== null)
                        <i class="bi bi-star-fill db-star"></i> {{ $kpi['avg_week'] }}
                    @else
                        —
                    @endif
                </div>
            </a>
        </div>

        {{-- Issue Reports --}}
        <div class="col">
            <a href="{{ route('reports-feedback.index', ['filter' => 'report']) }}" class="db-card db-kpi">
                <div class="db-kpi-top">
                    <span class="db-kpi-icon db-icon-red"><i class="bi bi-flag"></i></span>
                    <span class="db-kpi-tag">Today</span>
                </div>
                <div class="db-kpi-number">{{ number_format($kpi['issues_today']) }}</div>
                <div class="db-kpi-label">Issue Reports</div>
                <div class="db-kpi-meta">Submitted by students today</div>
            </a>
        </div>

    </div>


    {{-- ==========================================================
         LIVE NOW
    =========================================================== --}}

    <div class="db-card db-section mb-4" id="live-now">

        <div class="db-section-head">
            <div>
                <h3 class="db-section-title">
                    <span class="db-live-dot"></span>
                    Live Now
                </h3>
                <p class="db-section-sub">Buses on a trip right now, with the actual driver and bus.</p>
            </div>

            <a href="{{ route('reports-feedback.trips') }}" class="db-link">
                Trip Reports <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        @if (count($liveTrips))

            <div class="table-responsive">
                <table class="table db-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Bus</th>
                            <th>Driver</th>
                            <th>Schedule</th>
                            <th>Current Stop</th>
                            <th>Passengers</th>
                            <th>GPS</th>
                            <th>Started</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($liveTrips as $trip)
                            <tr>
                                <td><span class="db-plate">{{ $trip['plate'] }}</span></td>
                                <td>{{ $trip['driver'] }}</td>
                                <td>{{ $trip['schedule'] }}</td>
                                <td>
                                    <i class="bi bi-geo-alt db-muted"></i>
                                    {{ $trip['stop'] }}
                                </td>
                                <td>
                                    <strong>{{ $trip['passengers'] }}</strong>
                                    @if ($trip['capacity'])
                                        <span class="db-muted">/ {{ $trip['capacity'] }}</span>
                                    @endif
                                    @if ($trip['full'])
                                        <span class="db-chip db-chip-red ms-1">Full</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="db-chip {{ $trip['signal_class'] }}">{{ $trip['signal_label'] }}</span>
                                    @if ($trip['updated'])
                                        <div class="db-small">{{ $trip['updated'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $trip['since'] }}
                                    @if ($trip['late'])
                                        <div><span class="db-chip db-chip-red">{{ $trip['late_label'] }}</span></div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    {{-- For a trip the driver forgot to complete --}}
                                    <form method="POST" action="{{ $trip['end_url'] }}" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn btn-sm {{ $trip['late'] ? 'btn-danger' : 'btn-outline-danger' }}"
                                                onclick="return confirm('End trip {{ addslashes($trip['plate']) }} · {{ addslashes($trip['schedule']) }}?\n\nUse this only if the driver forgot to tap Complete Trip. Students still on board will be checked out, and the driver\'s app stops sharing location.')">
                                            End trip
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @else

            <div class="db-empty">
                <i class="bi bi-bus-front"></i>
                <p>No buses running right now.</p>
            </div>

        @endif

    </div>


    {{-- ==========================================================
         TODAY'S SCHEDULES + LATEST ISSUE REPORTS
    =========================================================== --}}

    <div class="row g-3 mb-4">

        {{-- Today's Schedules --}}
        <div class="col-xl-7">

            <div class="db-card db-section h-100">

                <div class="db-section-head">
                    <div>
                        <h3 class="db-section-title">Today's Schedules</h3>
                        <p class="db-section-sub">
                            Active schedules for {{ $now->format('l') }} ({{ $schedulesTotal }} total).
                        </p>
                    </div>

                    <a href="{{ route('schedules.index') }}" class="db-link">
                        View all <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                @if ($schedules->count())

                    <div class="db-list">
                        @foreach ($schedules as $schedule)
                            <div class="db-list-item">

                                <div class="db-sched-time">{{ $schedule['time'] }}</div>

                                <div class="db-sched-body">
                                    <div class="db-sched-route">
                                        @if ($schedule['stop_count'] === 0)
                                            <a href="{{ route('bus-routes.index', ['edit' => $schedule['id']]) }}"
                                               class="db-chip db-chip-red">No stops yet · Add</a>
                                        @elseif ($schedule['stop_count'] === 1)
                                            <a href="{{ route('bus-routes.index', ['edit' => $schedule['id']]) }}"
                                               class="db-chip db-chip-amber">Only 1 stop · Add</a>
                                        @else
                                            {{ $schedule['route'] }}
                                        @endif
                                    </div>

                                    <div class="db-sched-meta">
                                        <span>
                                            <i class="bi bi-person-badge"></i>
                                            @if ($schedule['driver_count'])
                                                {{ $schedule['drivers'] }}
                                                @if ($schedule['drivers_more'])
                                                    +{{ $schedule['drivers_more'] }} more
                                                @endif
                                            @else
                                                <span class="db-text-amber">No driver assigned</span>
                                            @endif
                                        </span>

                                        <span>
                                            <i class="bi bi-bus-front"></i>
                                            @if ($schedule['bus'])
                                                {{ $schedule['bus'] }}
                                                @if ($schedule['bus_not_in_service'])
                                                    <span class="db-text-amber">(Not in Service)</span>
                                                @endif
                                            @else
                                                No fixed bus
                                            @endif
                                        </span>

                                        @if ($schedule['trips_today'])
                                            <span>
                                                <i class="bi bi-signpost-split"></i>
                                                {{ $schedule['trips_today'] }} trip(s) today
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <span class="db-chip {{ $schedule['status_class'] }}">{{ $schedule['status_label'] }}</span>

                            </div>
                        @endforeach
                    </div>

                    @if ($schedulesTotal > $schedules->count())
                        <p class="db-more mb-0">
                            +{{ $schedulesTotal - $schedules->count() }} more today ·
                            <a href="{{ route('schedules.index') }}">View all schedules</a>
                        </p>
                    @endif

                @else

                    <div class="db-empty">
                        <i class="bi bi-calendar-x"></i>
                        <p>No active schedules for {{ $now->format('l') }}.</p>
                    </div>

                @endif

            </div>

        </div>


        {{-- Latest Issue Reports --}}
        <div class="col-xl-5">

            <div class="db-card db-section h-100">

                <div class="db-section-head">
                    <div>
                        <h3 class="db-section-title">Latest Issue Reports</h3>
                        <p class="db-section-sub">The {{ count($latestReports) ?: '' }} newest reports from students.</p>
                    </div>

                    <a href="{{ route('reports-feedback.index', ['filter' => 'report']) }}" class="db-link">
                        View all <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                @if (count($latestReports))

                    <div class="db-list">
                        @foreach ($latestReports as $report)
                            <div class="db-report">

                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span class="db-chip {{ $report['class'] }}">{{ $report['type'] }}</span>
                                    <span class="db-small">{{ $report['when'] }}</span>
                                </div>

                                <p class="db-report-text">{{ $report['description'] }}</p>

                                <div class="db-sched-meta">
                                    <span><i class="bi bi-person"></i> {{ $report['student'] }}</span>
                                    <span><i class="bi bi-bus-front"></i> {{ $report['trip'] }}</span>
                                </div>

                            </div>
                        @endforeach
                    </div>

                @else

                    <div class="db-empty">
                        <i class="bi bi-check2-circle"></i>
                        <p>No issue reports yet.</p>
                    </div>

                @endif

            </div>

        </div>

    </div>


    {{-- ==========================================================
         SYSTEM SNAPSHOT
    =========================================================== --}}

    <div class="db-section-head mb-3">
        <div>
            <h3 class="db-section-title">System Snapshot</h3>
            <p class="db-section-sub">Accounts, fleet and schedules in the system.</p>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">

        @foreach ($snapshot['tiles'] as $tile)
            <div class="col">
                <a href="{{ $tile['url'] }}" class="db-card db-tile">

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="db-kpi-icon {{ $tile['tone'] }}"><i class="bi {{ $tile['icon'] }}"></i></span>
                        <div>
                            <div class="db-tile-title">{{ $tile['title'] }}</div>
                            <div class="db-tile-total">{{ number_format($tile['total']) }}</div>
                        </div>
                    </div>

                    @foreach ($tile['lines'] as $line)
                        <div class="db-tile-line">
                            <span>{{ $line[0] }}</span>
                            <strong>{{ number_format($line[1]) }}</strong>
                        </div>
                    @endforeach

                    <div class="db-tile-bar-label">
                        <span>{{ $tile['bar_label'] }}</span>
                        <span>{{ $tile['bar'] }}%</span>
                    </div>

                    <div class="progress db-progress">
                        <div class="progress-bar {{ $tile['bar_class'] }}"
                             role="progressbar"
                             style="width: {{ $tile['bar'] }}%;"
                             aria-valuenow="{{ $tile['bar'] }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>

                </a>
            </div>
        @endforeach

    </div>

@endsection


{{-- ==========================================================
     DASHBOARD STYLES
=========================================================== --}}

@push('styles')
<style>

    /* ---------- Header ---------- */

    .db-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .db-heading {
        color: #17253a;
        font-size: 21px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .db-subtitle {
        color: #8994a5;
        font-size: 14px;
    }

    .db-dot-sep {
        margin: 0 4px;
    }

    .db-btn-refresh {
        background: #ffffff;
        border: 1px solid #dfe5ea;
        color: #17253a;
        font-size: 14px;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: 10px;
    }

    .db-btn-refresh:hover {
        border-color: #08bbd0;
        color: #08bbd0;
    }


    /* ---------- Needs attention ---------- */

    .db-attention {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        background: #fff8eb;
        border: 1px solid #fde7c2;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }

    .db-attention-title {
        color: #b45309;
        font-size: 14px;
        font-weight: 700;
        margin-right: 4px;
    }

    .db-attention-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        border: 1px solid #fde7c2;
        border-radius: 20px;
        padding: 6px 12px;
        color: #4b5a70;
        font-size: 13.5px;
        text-decoration: none;
    }

    .db-attention-chip:hover {
        border-color: #ef8700;
        color: #17253a;
    }

    .db-attention-chip strong {
        color: #d97706;
    }

    .db-chip-arrow {
        font-size: 11px;
        color: #8994a5;
    }


    /* ---------- Cards ---------- */

    .db-card {
        display: block;
        background: #ffffff;
        border: 1px solid #edf0f3;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.05);
        color: inherit;
        text-decoration: none;
    }

    a.db-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    a.db-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(23, 37, 58, 0.09);
        color: inherit;
    }


    /* ---------- KPI cards ---------- */

    .db-kpi {
        height: 100%;
        padding: 18px;
    }

    .db-kpi-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
    }

    .db-kpi-icon {
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .db-icon-cyan   { background: #e5f7fa; color: #08aabd; }
    .db-icon-green  { background: #e8faef; color: #0caf54; }
    .db-icon-blue   { background: #e9f2ff; color: #2869e6; }
    .db-icon-amber  { background: #fff3df; color: #ef8700; }
    .db-icon-red    { background: #fdecec; color: #dc3545; }
    .db-icon-purple { background: #f0e8ff; color: #8b42e8; }

    .db-kpi-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f4f6f8;
        color: #718096;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 20px;
    }

    .db-kpi-tag-live {
        background: #e8faef;
        color: #0caf54;
    }

    .db-kpi-number {
        color: #17253a;
        font-size: 30px;
        font-weight: 700;
        line-height: 1.15;
    }

    .db-kpi-of {
        color: #8994a5;
        font-size: 18px;
        font-weight: 600;
    }

    .db-kpi-label {
        color: #17253a;
        font-size: 15px;
        font-weight: 600;
        margin-top: 2px;
    }

    .db-kpi-meta {
        color: #8994a5;
        font-size: 13px;
        margin-top: 6px;
        line-height: 1.5;
    }

    .db-star {
        color: #f5a524;
    }


    /* ---------- Sections ---------- */

    .db-section {
        padding: 20px;
    }

    .db-section-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 16px;
    }

    .db-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #17253a;
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 3px;
    }

    .db-section-sub {
        color: #8994a5;
        font-size: 13.5px;
        margin-bottom: 0;
    }

    .db-link {
        color: #08bbd0;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }

    .db-link:hover {
        color: #2c7c96;
    }

    .db-live-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #0caf54;
        display: inline-block;
        box-shadow: 0 0 0 0 rgba(12, 175, 84, 0.5);
        animation: db-pulse 1.8s infinite;
    }

    @keyframes db-pulse {
        0%   { box-shadow: 0 0 0 0 rgba(12, 175, 84, 0.5); }
        70%  { box-shadow: 0 0 0 7px rgba(12, 175, 84, 0); }
        100% { box-shadow: 0 0 0 0 rgba(12, 175, 84, 0); }
    }


    /* ---------- Table ---------- */

    .db-table {
        font-size: 14.5px;
        color: #4b5a70;
    }

    .db-table thead th {
        background: #f7f9fb;
        color: #718096;
        font-size: 13px;
        font-weight: 600;
        border-bottom: 1px solid #edf0f3;
        white-space: nowrap;
        padding: 11px 12px;
    }

    .db-table tbody td {
        padding: 12px;
        border-color: #f0f2f5;
    }

    .db-plate {
        display: inline-block;
        background: #17253a;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        letter-spacing: 0.5px;
        padding: 4px 10px;
        border-radius: 7px;
        white-space: nowrap;
    }


    /* ---------- Chips ---------- */

    .db-chip {
        display: inline-block;
        font-size: 12.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 20px;
        white-space: nowrap;
        text-decoration: none;
    }

    .db-chip-green { background: #e8faef; color: #0a9a4a; }
    .db-chip-amber { background: #fff4df; color: #c26d00; }
    .db-chip-red   { background: #fdecec; color: #c82333; }
    .db-chip-grey  { background: #f1f3f6; color: #6b7685; }
    .db-chip-blue  { background: #e9f2ff; color: #2869e6; }

    a.db-chip:hover {
        filter: brightness(0.96);
    }

    .db-type-delay     { background: #fff4df; color: #c26d00; }
    .db-type-driver    { background: #fdecec; color: #c82333; }
    .db-type-condition { background: #e5f7fa; color: #0790a1; }
    .db-type-crowd     { background: #f0e8ff; color: #7a35d6; }
    .db-type-app       { background: #e9f2ff; color: #2869e6; }
    .db-type-other     { background: #f1f3f6; color: #6b7685; }


    /* ---------- Lists ---------- */

    .db-list-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid #f0f2f5;
    }

    .db-list-item:first-child {
        padding-top: 0;
    }

    .db-list-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .db-sched-time {
        min-width: 116px;
        color: #17253a;
        font-size: 14.5px;
        font-weight: 700;
    }

    .db-sched-body {
        flex: 1;
        min-width: 0;
    }

    .db-sched-route {
        color: #17253a;
        font-size: 14.5px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .db-sched-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 14px;
        color: #8994a5;
        font-size: 13px;
    }

    .db-sched-meta i {
        margin-right: 3px;
    }

    .db-report {
        padding: 12px 0;
        border-bottom: 1px solid #f0f2f5;
    }

    .db-report:first-child {
        padding-top: 0;
    }

    .db-report:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .db-report-text {
        color: #4b5a70;
        font-size: 14.5px;
        margin: 6px 0 6px;
    }

    .db-more {
        color: #8994a5;
        font-size: 13.5px;
        margin-top: 14px;
    }

    .db-more a {
        color: #08bbd0;
        font-weight: 600;
        text-decoration: none;
    }


    /* ---------- Snapshot tiles ---------- */

    .db-tile {
        height: 100%;
        padding: 18px;
    }

    .db-tile-title {
        color: #718096;
        font-size: 14px;
        font-weight: 600;
    }

    .db-tile-total {
        color: #17253a;
        font-size: 24px;
        font-weight: 700;
        line-height: 1.2;
    }

    .db-tile-line {
        display: flex;
        justify-content: space-between;
        color: #4b5a70;
        font-size: 14px;
        padding: 4px 0;
    }

    .db-tile-line strong {
        color: #17253a;
    }

    .db-tile-bar-label {
        display: flex;
        justify-content: space-between;
        color: #8994a5;
        font-size: 12.5px;
        margin: 12px 0 6px;
    }

    .db-progress {
        height: 7px;
        background: #edf0f3;
        border-radius: 10px;
    }

    .db-bar-blue   { background: #2869e6; }
    .db-bar-green  { background: #0caf54; }
    .db-bar-cyan   { background: #08bbd0; }
    .db-bar-purple { background: #8b42e8; }


    /* ---------- Misc ---------- */

    .db-muted {
        color: #8994a5;
    }

    .db-small {
        color: #8994a5;
        font-size: 12.5px;
        margin-top: 2px;
        white-space: nowrap;
    }

    .db-text-amber {
        color: #c26d00;
    }

    .db-empty {
        text-align: center;
        color: #8994a5;
        padding: 28px 10px;
    }

    .db-empty i {
        font-size: 30px;
        color: #c3cad4;
    }

    .db-empty p {
        font-size: 14.5px;
        margin: 8px 0 0;
    }


    /* ---------- Responsive ---------- */

    @media (max-width: 767px) {

        .db-heading {
            font-size: 19px;
        }

        .db-kpi-number {
            font-size: 26px;
        }

        .db-list-item {
            flex-wrap: wrap;
        }

        .db-sched-time {
            min-width: 0;
        }

    }

</style>
@endpush


{{-- ==========================================================
     AUTO REFRESH (every 60 s, only while the tab is visible)
=========================================================== --}}

@push('scripts')
<script>
    (function () {
        var loadedAt = Date.now();
        var interval = 60000;

        setInterval(function () {
            if (document.visibilityState === 'visible' && Date.now() - loadedAt >= interval) {
                window.location.reload();
            }
        }, 5000);
    })();
</script>
@endpush