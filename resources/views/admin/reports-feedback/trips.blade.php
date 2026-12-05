@extends('layouts.admin')

@section('title', 'Trip Reports')

@section('page-title', 'Reports & Feedback')

@push('styles')
    @include('admin.reports-feedback._styles')
@endpush

@section('content')

    <p class="rf-subtitle mb-3">
        Review feedback and issue reports from students, and generate shuttle trip reports.
    </p>

    {{-- Tabs --}}
    <div class="rf-tabs">
        <a href="{{ route('reports-feedback.index') }}" class="rf-tab">
            <i class="bi bi-chat-left-text"></i> Feedback &amp; Reports
        </a>
        <a href="{{ route('reports-feedback.trips') }}" class="rf-tab active">
            <i class="bi bi-bus-front"></i> Trip Reports
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rf-alert" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($filters['notice'])
        <div class="alert alert-warning rf-alert" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $filters['notice'] }}
        </div>
    @endif

    {{-- Report header + filters --}}
    <div class="rf-card p-4 mb-4">

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h6 class="rf-section-title">Trip Report · {{ $rangeLabel }}</h6>
                <p class="rf-section-subtitle">Trips are counted on the date the driver started them.</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('reports-feedback.trips.print', $params) }}" target="_blank" class="btn rf-btn-outline">
                    <i class="bi bi-printer me-1"></i> Print Report
                </a>
                <a href="{{ route('reports-feedback.trips.print', $params + ['students' => 1]) }}" target="_blank" class="btn rf-btn-outline">
                    <i class="bi bi-people me-1"></i> Print with Student Lists
                </a>
                <a href="{{ route('reports-feedback.trips.export', $params) }}" class="btn rf-btn-primary">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($quickRanges as $range)
                <a href="{{ $range['url'] }}" class="rf-chip-link {{ $range['active'] ? 'active' : '' }}">{{ $range['label'] }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('reports-feedback.trips') }}" class="row g-3 align-items-end">

            <div class="col-xl-2 col-md-4">
                <label class="rf-label">From</label>
                <input type="date" name="date_from" value="{{ $filters['from']->toDateString() }}" class="form-control rf-input">
            </div>

            <div class="col-xl-2 col-md-4">
                <label class="rf-label">To</label>
                <input type="date" name="date_to" value="{{ $filters['to']->toDateString() }}" class="form-control rf-input">
            </div>

            <div class="col-xl-2 col-md-4">
                <label class="rf-label">Bus</label>
                <select name="bus" class="form-select rf-input">
                    <option value="">All buses</option>
                    @foreach ($buses as $bus)
                        <option value="{{ $bus->BusID }}" {{ $filters['bus'] === $bus->BusID ? 'selected' : '' }}>{{ $bus->BusPlateNo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-2 col-md-4">
                <label class="rf-label">Driver</label>
                <select name="driver" class="form-select rf-input">
                    <option value="">All drivers</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->UserID }}" {{ $filters['driver'] === $driver->UserID ? 'selected' : '' }}>{{ $driver->UserName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-2 col-md-4">
                <label class="rf-label">Status</label>
                <select name="status" class="form-select rf-input">
                    <option value="">All statuses</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" {{ $filters['status'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-2 col-md-4 d-flex gap-2">
                <button type="submit" class="btn rf-btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('reports-feedback.trips') }}" class="btn rf-btn-light" title="Reset to today">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Summary cards --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <div class="rf-card rf-stat">
                <div class="rf-stat-icon rf-icon-cyan"><i class="bi bi-bus-front"></i></div>
                <div>
                    <div class="rf-stat-number">{{ number_format($summary['trips']) }}</div>
                    <div class="rf-stat-label">Trips</div>
                    <div class="rf-stat-sub">{{ $summary['completed'] }} completed · {{ $summary['running'] }} running</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="rf-card rf-stat">
                <div class="rf-stat-icon rf-icon-blue"><i class="bi bi-people"></i></div>
                <div>
                    <div class="rf-stat-number">{{ number_format($summary['boardings']) }}</div>
                    <div class="rf-stat-label">Student Boardings</div>
                    <div class="rf-stat-sub">{{ $summary['students'] }} unique {{ \Illuminate\Support\Str::plural('student', $summary['students']) }}</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="rf-card rf-stat">
                <div class="rf-stat-icon rf-icon-orange"><i class="bi bi-star-fill"></i></div>
                <div>
                    <div class="rf-stat-number">{{ $summary['avg_rating'] !== null ? number_format($summary['avg_rating'], 1) : '-' }}</div>
                    <div class="rf-stat-label">Average Rating</div>
                    <div class="rf-stat-sub">{{ $summary['ratings'] }} {{ \Illuminate\Support\Str::plural('rating', $summary['ratings']) }}</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="rf-card rf-stat">
                <div class="rf-stat-icon rf-icon-red"><i class="bi bi-exclamation-triangle"></i></div>
                <div>
                    <div class="rf-stat-number">{{ number_format($summary['reports']) }}</div>
                    <div class="rf-stat-label">Issue Reports</div>
                    <div class="rf-stat-sub">Linked to these trips</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Trips table --}}
    <div class="rf-card p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h6 class="rf-section-title">Trips</h6>
                <p class="rf-section-subtitle">Actual bus and driver used on each trip. Open a trip to see its student list.</p>
            </div>
            <div class="rf-muted">{{ $operations->total() }} {{ \Illuminate\Support\Str::plural('trip', $operations->total()) }}</div>
        </div>

        <div class="table-responsive">
            <table class="table rf-table mb-0">
                <thead>
                    <tr>
                        <th>{{ $multiDay ? 'Date / Time' : 'Time' }}</th>
                        <th>Schedule</th>
                        <th>Bus</th>
                        <th>Driver</th>
                        <th>Route</th>
                        <th>Students</th>
                        <th>Feedback</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trips as $trip)
                        <tr>
                            <td class="text-nowrap">
                                @if ($multiDay)
                                    <div class="rf-strong">{{ $trip['date'] }}</div>
                                @endif
                                <div class="{{ $multiDay ? '' : 'rf-strong' }}">
                                    {{ $trip['started'] }} – {{ $trip['ended'] ?? 'now' }}
                                </div>
                                @if ($trip['duration'])
                                    <div class="rf-muted">{{ $trip['duration'] }}</div>
                                @endif
                            </td>

                            <td>
                                <div class="rf-strong">{{ $trip['schedule'] }}</div>
                                <div class="rf-muted">Trip #{{ $trip['id'] }}</div>
                            </td>

                            <td>
                                <div class="rf-strong">{{ $trip['plate'] }}</div>
                                @if ($trip['capacity'])
                                    <div class="rf-muted">{{ $trip['capacity'] }} seats</div>
                                @endif
                            </td>

                            <td>{{ $trip['driver'] }}</td>

                            <td class="rf-description">
                                <div>{{ $trip['route_short'] }}</div>
                                <div class="rf-muted">{{ count($trip['stops']) }} {{ \Illuminate\Support\Str::plural('stop', count($trip['stops'])) }}</div>
                            </td>

                            <td class="text-nowrap">
                                <span class="rf-strong">{{ $trip['students_count'] }}</span>
                                @if ($trip['capacity'])
                                    <span class="rf-muted">/ {{ $trip['capacity'] }}</span>
                                @endif
                            </td>

                            <td>
                                @if ($trip['rating_avg'] !== null)
                                    <span class="rf-rating"><i class="bi bi-star-fill"></i> {{ $trip['rating_avg'] }}</span>
                                    <span class="rf-muted">({{ $trip['ratings_count'] }})</span>
                                @else
                                    <span class="rf-muted">No rating</span>
                                @endif
                                @if ($trip['reports_count'] > 0)
                                    <div class="mt-1">
                                        <span class="rf-badge rf-type-driver">
                                            {{ $trip['reports_count'] }} {{ \Illuminate\Support\Str::plural('issue', $trip['reports_count']) }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td>
                                <span class="rf-badge {{ $trip['status_class'] }}">
                                    @if ($trip['status'] === 'Active')<span class="rf-dot"></span>@endif
                                    {{ $trip['status_label'] }}
                                </span>
                            </td>

                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <button type="button" class="rf-action-btn rf-action-view"
                                            data-bs-toggle="modal" data-bs-target="#tripModal"
                                            data-trip-id="{{ $trip['id'] }}" title="View trip and students">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="{{ $trip['print_url'] }}" target="_blank" class="rf-action-btn rf-action-print" title="Print student list">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-calendar-x rf-empty-icon"></i>
                                <div class="rf-strong mt-2">No trips found for {{ $rangeLabel }}</div>
                                <div class="rf-muted">Trips appear here when a driver starts a schedule in the mobile app.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($operations->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                <div class="rf-muted">
                    Showing {{ $operations->firstItem() }} to {{ $operations->lastItem() }} of {{ $operations->total() }} trips
                </div>
                {{ $operations->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

    {{-- Trip details modal (filled by JS) --}}
    <div class="modal fade" id="tripModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
            <div class="modal-content rf-modal">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="tripModalTitle">Trip</h5>
                        <div class="rf-muted" id="tripModalSub"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="tripModalBody"></div>
                <div class="modal-footer">
                    <a href="#" target="_blank" class="btn rf-btn-outline me-auto" id="tripPrintBtn">
                        <i class="bi bi-printer me-1"></i> Print Student List
                    </a>
                    <button type="button" class="btn rf-btn-light px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const tripData = @json($tripData);

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const dash = (v) => (v === null || v === undefined || v === '') ? '-' : esc(v);
    const row = (label, html) => `<div class="rf-detail-row"><span>${esc(label)}</span><strong>${html}</strong></div>`;
    const stars = (n) => (n !== null && n !== undefined) ? `<span class="rf-rating"><i class="bi bi-star-fill"></i> ${esc(n)}</span>` : '<span class="rf-muted">-</span>';

    const modal = document.getElementById('tripModal');

    modal.addEventListener('show.bs.modal', (event) => {
        const t = tripData[event.relatedTarget?.dataset.tripId];
        if (!t) return;

        document.getElementById('tripModalTitle').textContent = `Trip #${t.id} · ${t.plate}`;
        document.getElementById('tripModalSub').textContent = `${t.date} · ${t.schedule}`;
        document.getElementById('tripPrintBtn').href = t.print_url;

        const stops = t.stops.length
            ? t.stops.map((s, i) => `<span class="text-nowrap">${i + 1}. ${esc(s)}</span>`).join(' <i class="bi bi-arrow-right text-muted"></i> ')
            : '<span class="rf-muted">No stops recorded</span>';

        const students = t.students.length
            ? `<div class="table-responsive">
                    <table class="table rf-table mb-0">
                        <thead><tr>
                            <th>#</th><th>Student</th><th>Matric No</th><th>Contact</th>
                            <th>Check-in</th><th>Status</th><th>Rating</th><th>Feedback</th>
                        </tr></thead>
                        <tbody>
                            ${t.students.map((s) => `
                                <tr>
                                    <td class="rf-muted">${s.no}</td>
                                    <td class="rf-strong">${esc(s.name)}</td>
                                    <td>${dash(s.matric)}</td>
                                    <td>${dash(s.contact)}</td>
                                    <td class="text-nowrap">${dash(s.time)}</td>
                                    <td><span class="rf-badge ${s.status === 'Checked In' ? 'rf-checkin-in' : 'rf-checkin-out'}">${esc(s.status)}</span></td>
                                    <td>${stars(s.rating)}</td>
                                    <td class="rf-description">${dash(s.comment)}</td>
                                </tr>`).join('')}
                        </tbody>
                    </table>
               </div>
               <div class="rf-muted mt-2">"Checked In" on a completed trip means the student did not tap Check Out. Contact numbers are shown here only, not in print or Excel.</div>`
            : `<div class="text-center rf-muted py-4">
                    <i class="bi bi-people rf-empty-icon d-block mb-1"></i>
                    No students checked in on this trip.
               </div>`;

        const issues = t.issues.length
            ? t.issues.map((r) => `
                <div class="rf-detail-block mb-2">
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                        <span class="rf-badge ${esc(r.type_class)}">${esc(r.type)}</span>
                        <span class="rf-strong">${esc(r.student)}</span>
                        <span class="rf-muted">${esc(r.date)}</span>
                    </div>
                    <div class="rf-description-full">${esc(r.description)}</div>
                </div>`).join('')
            : '<div class="rf-muted">No issue reports for this trip.</div>';

        document.getElementById('tripModalBody').innerHTML = `
            <div class="row g-3 mb-3">
                <div class="col-lg-4">
                    <div class="rf-detail-block h-100">
                        <div class="rf-detail-title"><i class="bi bi-clock-history me-1"></i> Trip</div>
                        ${row('Date', esc(t.date))}
                        ${row('Schedule', esc(t.schedule))}
                        ${row('Started', esc(t.started))}
                        ${row('Ended', t.ended ? esc(t.ended) : 'Still running')}
                        ${row('Duration', dash(t.duration))}
                        ${row('Status', `<span class="rf-badge ${esc(t.status_class)}">${esc(t.status_label)}</span>`)}
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="rf-detail-block h-100">
                        <div class="rf-detail-title"><i class="bi bi-bus-front me-1"></i> Bus &amp; Driver</div>
                        ${row('Bus', esc(t.plate))}
                        ${row('Capacity', t.capacity ? esc(t.capacity) + ' seats' : '-')}
                        ${row('Driver', esc(t.driver))}
                        ${row('Driver contact', dash(t.driver_contact))}
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="rf-detail-block h-100">
                        <div class="rf-detail-title"><i class="bi bi-bar-chart me-1"></i> Passengers &amp; Feedback</div>
                        ${row('Students', esc(t.students_count) + (t.capacity ? ' / ' + esc(t.capacity) : ''))}
                        ${row('Checked out', esc(t.checked_out))}
                        ${row('Average rating', t.rating_avg !== null ? stars(t.rating_avg) + ` <span class="rf-muted">(${esc(t.ratings_count)})</span>` : '-')}
                        ${row('Issue reports', esc(t.reports_count))}
                    </div>
                </div>
            </div>

            <div class="rf-detail-block mb-3">
                <div class="rf-detail-title"><i class="bi bi-signpost-split me-1"></i> Route (${t.stops.length} stops)</div>
                <div class="rf-route-line">${stops}</div>
            </div>

            <h6 class="rf-section-title mb-2"><i class="bi bi-people me-1"></i> Student List</h6>
            <div class="mb-4">${students}</div>

            <h6 class="rf-section-title mb-2"><i class="bi bi-exclamation-triangle me-1"></i> Issue Reports</h6>
            ${issues}`;
    });
})();
</script>
@endpush