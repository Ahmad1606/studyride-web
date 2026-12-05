@extends('layouts.admin')

@section('title', 'Reports & Feedback')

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
        <a href="{{ route('reports-feedback.index') }}" class="rf-tab active">
            <i class="bi bi-chat-left-text"></i> Feedback &amp; Reports
        </a>
        <a href="{{ route('reports-feedback.trips') }}" class="rf-tab">
            <i class="bi bi-bus-front"></i> Trip Reports
        </a>
    </div>

    {{-- Flash messages --}}
    @foreach (['success' => ['success', 'bi-check-circle'], 'warning' => ['warning', 'bi-exclamation-triangle'], 'error' => ['danger', 'bi-exclamation-circle']] as $key => [$alertClass, $alertIcon])
        @if (session($key))
            <div class="alert alert-{{ $alertClass }} alert-dismissible fade show rf-alert" role="alert">
                <i class="bi {{ $alertIcon }} me-2"></i>{{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rf-alert" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Summary cards (also filters) --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">
        @foreach ($cards as $card)
            <div class="col">
                <a href="{{ $card['url'] }}" class="rf-card rf-stat {{ $card['active'] ? 'active' : '' }}">
                    <div class="rf-stat-icon {{ $card['class'] }}">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="rf-stat-number">{{ $card['value'] }}</div>
                        <div class="rf-stat-label">{{ $card['label'] }}</div>
                        <div class="rf-stat-sub">{{ $card['sub'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Main card --}}
    <div class="rf-card p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h6 class="rf-section-title">Submissions</h6>
                <p class="rf-section-subtitle">
                    Search by description, student name, email, matric number, bus plate or driver.
                </p>
            </div>
            <div class="rf-muted">{{ $reports->total() }} {{ \Illuminate\Support\Str::plural('record', $reports->total()) }}</div>
        </div>

        {{-- Search & filters --}}
        <form method="GET" action="{{ route('reports-feedback.index') }}" class="row g-3 align-items-end mb-4">

            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif

            <div class="col-xl-4 col-lg-6">
                <label class="rf-label">Search</label>
                <div class="input-group">
                    <span class="input-group-text rf-input-icon"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control rf-input" placeholder="Description, student, plate or driver...">
                </div>
            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">
                <label class="rf-label">Type</label>
                <select name="type" class="form-select rf-input">
                    <option value="">All types</option>
                    @foreach ($types as $typeOption)
                        <option value="{{ $typeOption }}" {{ $type === $typeOption ? 'selected' : '' }}>{{ $typeOption }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">
                <label class="rf-label">Rating</label>
                <select name="rating" class="form-select rf-input">
                    <option value="">Any rating</option>
                    @for ($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" {{ (string) $rating === (string) $star ? 'selected' : '' }}>{{ $star }} ★</option>
                    @endfor
                </select>
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="rf-label">From</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control rf-input">
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6">
                <label class="rf-label">To</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control rf-input">
            </div>

            <div class="col-12 col-lg-4 col-xl-12 d-flex gap-2 justify-content-xl-end">
                <button type="submit" class="btn rf-btn-primary px-4">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('reports-feedback.index') }}" class="btn rf-btn-light px-3" title="Reset filters">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            </div>
        </form>

        {{-- Table --}}
        <div class="table-responsive">
            <table class="table rf-table mb-0">
                <thead>
                    <tr>
                        <th>Submitted By</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Trip</th>
                        <th>Rating</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>
                                @if ($row['user'])
                                    <div class="rf-strong">{{ $row['user']['name'] }}</div>
                                    <div class="rf-muted">{{ $row['user']['matric'] ?? $row['user']['email'] }}</div>
                                @else
                                    <span class="rf-muted">Unknown user</span>
                                @endif
                            </td>

                            <td>
                                <span class="rf-badge {{ $row['type_class'] }}">{{ $row['type'] }}</span>
                            </td>

                            <td class="rf-description">{{ $row['short'] }}</td>

                            <td>
                                @if ($row['trip'])
                                    <div class="rf-strong">{{ $row['trip']['plate'] }}</div>
                                    <div class="rf-muted">{{ $row['trip']['schedule'] }}</div>
                                @else
                                    <span class="rf-muted">General</span>
                                @endif
                            </td>

                            <td>
                                @if ($row['rating'] !== null)
                                    <span class="rf-rating"><i class="bi bi-star-fill"></i> {{ $row['rating'] }}</span>
                                @else
                                    <span class="rf-muted">-</span>
                                @endif
                            </td>

                            <td>
                                <div class="rf-strong">{{ $row['date'] }}</div>
                                <div class="rf-muted">{{ $row['time'] }}</div>
                            </td>

                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <button type="button" class="rf-action-btn rf-action-view"
                                            data-bs-toggle="modal" data-bs-target="#reportModal"
                                            data-report-id="{{ $row['id'] }}" title="View details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="rf-action-btn rf-action-delete"
                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-delete-url="{{ $row['delete_url'] }}"
                                            data-delete-label="{{ $row['delete_label'] }}" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox rf-empty-icon"></i>
                                <div class="rf-strong mt-2">No reports or feedback found</div>
                                <div class="rf-muted">
                                    {{ $hasFilters ? 'Try changing the search or filters.' : 'Submissions from the mobile app will appear here.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reports->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                <div class="rf-muted">
                    Showing {{ $reports->firstItem() }} to {{ $reports->lastItem() }} of {{ $reports->total() }} records
                </div>
                {{ $reports->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

    {{-- Details modal (filled by JS) --}}
    <div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content rf-modal">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="reportModalTitle">Details</h5>
                        <div class="rf-muted" id="reportModalSub"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="reportModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn rf-btn-delete-text me-auto" id="reportDeleteBtn"
                            data-bs-toggle="modal" data-bs-target="#deleteModal">
                        <i class="bi bi-trash me-1"></i> Delete
                    </button>
                    <button type="button" class="btn rf-btn-light px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete confirm modal --}}
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="deleteForm" class="modal-content rf-modal">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title mb-0">Delete submission?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2" style="font-size:15px;">
                        You are about to delete <strong id="deleteLabel"></strong>.
                    </p>
                    <p class="rf-muted mb-0">
                        This cannot be undone. If it has a rating, the driver's average rating will change.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn rf-btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn rf-btn-danger px-4">
                        <i class="bi bi-trash me-1"></i> Delete
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const reportData = @json($reportData);

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const dash = (v) => (v === null || v === undefined || v === '') ? '-' : esc(v);
    const row = (label, html) => `<div class="rf-detail-row"><span>${esc(label)}</span><strong>${html}</strong></div>`;

    const reportModal = document.getElementById('reportModal');

    reportModal.addEventListener('show.bs.modal', (event) => {
        const r = reportData[event.relatedTarget?.dataset.reportId];
        if (!r) return;

        document.getElementById('reportModalTitle').textContent = r.is_feedback ? 'Feedback' : r.type + ' Report';
        document.getElementById('reportModalSub').textContent = `ID #${r.id} · ${r.date} ${r.time}`;

        const user = r.user
            ? row('Name', esc(r.user.name)) + row('Email', esc(r.user.email)) + row('Matric No', dash(r.user.matric)) + row('Contact', dash(r.user.contact))
            : '<div class="rf-muted">User record not available.</div>';

        let trip = '<div class="rf-muted">General submission, not linked to a trip.</div>';

        if (r.trip) {
            trip = row('Trip', '#' + esc(r.trip.id))
                + row('Date', dash(r.trip.date))
                + row('Schedule', esc(r.trip.schedule))
                + row('Bus', esc(r.trip.plate))
                + row('Driver', esc(r.trip.driver))
                + row('Time', esc(r.trip.started) + ' – ' + (r.trip.ended ? esc(r.trip.ended) : 'running'))
                + row('Status', esc(r.trip.status))
                + (r.check_in ? row('Student check-in', esc(r.check_in.status) + ' · ' + dash(r.check_in.time)) : '')
                + (r.trip.url ? `<a href="${esc(r.trip.url)}" class="d-inline-block mt-2 fw-semibold" style="font-size:14px;">Open in Trip Reports <i class="bi bi-arrow-right"></i></a>` : '');
        }

        const rating = r.rating !== null
            ? `<span class="rf-badge rf-type-delay"><i class="bi bi-star-fill"></i> ${esc(r.rating)} / 5</span>`
            : '';

        document.getElementById('reportModalBody').innerHTML = `
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="rf-badge ${esc(r.type_class)}">${esc(r.type)}</span>${rating}
            </div>
            <div class="rf-detail-block mb-3">
                <div class="rf-detail-title"><i class="bi bi-card-text me-1"></i> Description</div>
                <div class="rf-description-full">${esc(r.description)}</div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="rf-detail-block h-100">
                        <div class="rf-detail-title"><i class="bi bi-person me-1"></i> Submitted By</div>
                        ${user}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="rf-detail-block h-100">
                        <div class="rf-detail-title"><i class="bi bi-bus-front me-1"></i> Related Trip</div>
                        ${trip}
                    </div>
                </div>
            </div>`;

        const deleteBtn = document.getElementById('reportDeleteBtn');
        deleteBtn.dataset.deleteUrl = r.delete_url;
        deleteBtn.dataset.deleteLabel = r.delete_label;
    });

    document.getElementById('deleteModal').addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        if (!btn) return;
        document.getElementById('deleteForm').action = btn.dataset.deleteUrl;
        document.getElementById('deleteLabel').textContent = btn.dataset.deleteLabel;
    });
})();
</script>
@endpush