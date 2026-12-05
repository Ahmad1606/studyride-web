@extends('layouts.admin')

@section('title', 'Announcements')

@section('page-title', 'Announcements')


@push('styles')
<style>

    .an-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
    .an-title { font-size: 24px; font-weight: 700; color: #17253A; margin: 0; }
    .an-sub { color: #8994A5; font-size: 14.5px; margin: 4px 0 0; max-width: 720px; }

    .an-btn-primary { background: #08BBD0; border: none; color: #FFFFFF; font-weight: 600; font-size: 14.5px; padding: 10px 18px; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px; }
    .an-btn-primary:hover, .an-btn-primary:focus { background: #07A6B9; color: #FFFFFF; }
    .an-btn-light { background: #F2F5F7; border: none; color: #4B5A70; font-weight: 600; font-size: 14.5px; padding: 10px 18px; border-radius: 10px; }
    .an-btn-light:hover { background: #E7EBEF; color: #17253A; }

    .an-alert { border-radius: 12px; font-size: 14.5px; }

    /* Summary cards */
    .an-cards { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    @media (max-width: 1399px) { .an-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 767px) { .an-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

    .an-card { display: flex; align-items: center; gap: 12px; background: #FFFFFF; border-radius: 14px; padding: 16px; box-shadow: 0 2px 10px rgba(23, 37, 58, 0.06); text-decoration: none; border: 2px solid transparent; transition: all 0.2s ease; }
    .an-card:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(23, 37, 58, 0.09); }
    .an-card.active { border-color: #08BBD0; }
    .an-card-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
    .an-card-value { font-size: 22px; font-weight: 700; color: #17253A; line-height: 1.1; }
    .an-card-label { font-size: 13px; color: #8994A5; font-weight: 600; }

    /* Boxes */
    .an-box { background: #FFFFFF; border-radius: 14px; box-shadow: 0 2px 10px rgba(23, 37, 58, 0.06); padding: 18px 20px; margin-bottom: 20px; }
    .an-box-table { padding: 0; overflow: hidden; }
    .an-filter .form-control, .an-filter .form-select { font-size: 14.5px; padding: 9px 12px; border-radius: 10px; border-color: #E2E7EC; }

    /* Table */
    .an-table { font-size: 14.5px; margin: 0; }
    .an-table thead th { font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.4px; color: #8994A5; font-weight: 700; background: #F8FAFB; border-bottom: 1px solid #EEF1F4; padding: 12px 16px; white-space: nowrap; }
    .an-table td { padding: 14px 16px; vertical-align: middle; border-color: #F0F2F5; color: #4B5A70; }
    .an-item-title { font-weight: 700; color: #17253A; font-size: 15px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .an-item-text { color: #8994A5; font-size: 13.5px; margin-top: 3px; max-width: 480px; }
    .an-item-meta { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; }
    .an-note { font-size: 12.5px; color: #8994A5; margin-top: 4px; }
    .an-aud-cell { display: inline-flex; align-items: center; gap: 7px; font-weight: 600; color: #17253A; white-space: nowrap; }
    .an-aud-cell i { color: #2C7C96; font-size: 16px; }

    /* Chips */
    .an-chip { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 600; padding: 4px 10px; border-radius: 999px; white-space: nowrap; line-height: 1.4; }
    .an-c-grey   { background: #EEF1F4; color: #4B5A70; }
    .an-c-cyan   { background: #E6F8FA; color: #078C9C; }
    .an-c-purple { background: #F1ECFC; color: #6B45C9; }
    .an-c-teal   { background: #E5F5F1; color: #12806A; }
    .an-c-red    { background: #FDECEE; color: #C62F3D; }
    .an-c-amber  { background: #FFF4E0; color: #A76A10; }
    .an-c-green  { background: #E8F7EE; color: #1E8A50; }
    .an-c-blue   { background: #E8F0FE; color: #2F6FDB; }
    .an-c-muted  { background: #F5F6F8; color: #8994A5; }

    /* Action icons */
    .an-actions { display: inline-flex; gap: 6px; }
    .an-icon { width: 38px; height: 38px; border-radius: 10px; border: none; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; background: #F2F5F7; color: #4B5A70; transition: all 0.2s ease; }
    .an-icon:hover { filter: brightness(0.95); transform: translateY(-1px); }
    .an-icon-blue  { background: #E6F8FA; color: #08BBD0; }
    .an-icon-green { background: #E8F7EE; color: #1E8A50; }
    .an-icon-amber { background: #FFF4E0; color: #A76A10; }
    .an-icon-red   { background: #FDECEE; color: #DC3545; }

    .an-empty { text-align: center; padding: 48px 20px; color: #8994A5; }
    .an-empty i { font-size: 40px; color: #C5CDD6; display: block; margin-bottom: 10px; }
    .an-empty-title { font-size: 16px; font-weight: 700; color: #17253A; }

    /* Modals */
    .an-modal { border: none; border-radius: 16px; }
    .an-modal .modal-header { border-bottom: 1px solid #EEF1F4; padding: 18px 22px; }
    .an-modal .modal-title { font-size: 19px; font-weight: 700; color: #17253A; }
    .an-modal .modal-body { padding: 22px; }
    .an-modal .modal-footer { border-top: 1px solid #EEF1F4; padding: 14px 22px; }
    .an-modal .form-label { font-size: 13.5px; font-weight: 600; color: #17253A; margin-bottom: 6px; }
    .an-modal .form-control, .an-modal .form-select { font-size: 14.5px; padding: 9px 12px; border-radius: 10px; border-color: #E2E7EC; }
    .an-help { font-size: 12.5px; color: #8994A5; margin-top: 4px; }
    .an-count { font-size: 12px; color: #8994A5; float: right; font-weight: 500; }

    .an-aud { display: flex; gap: 8px; flex-wrap: wrap; }
    .an-aud .btn { font-size: 14px; font-weight: 600; border-radius: 10px; border: 1px solid #E2E7EC; color: #4B5A70; padding: 8px 14px; background: #FFFFFF; }
    .an-aud .btn-check:checked + .btn { background: #E6F8FA; border-color: #08BBD0; color: #078C9C; }

    .an-auto-note { background: #F1ECFC; color: #6B45C9; border-radius: 10px; padding: 10px 14px; font-size: 13.5px; font-weight: 600; margin-bottom: 16px; }

    /* Phone preview */
    .an-preview-label { font-size: 12.5px; font-weight: 700; color: #8994A5; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; text-align: center; }
    .an-phone { background: #F5F7F9; border-radius: 26px; border: 8px solid #17253A; overflow: hidden; max-width: 330px; margin: 0 auto; }
    .an-phone-head { background: linear-gradient(135deg, #17253A, #1E3A56); color: #FFFFFF; padding: 16px 18px; font-weight: 600; font-size: 15px; display: flex; align-items: center; gap: 8px; }
    .an-phone-body { padding: 14px; min-height: 260px; }
    .an-pcard { background: #FFFFFF; border-radius: 16px; padding: 14px; box-shadow: 0 2px 8px rgba(23, 37, 58, 0.07); border-left: 4px solid #08BBD0; }
    .an-pcard.is-important { border-left-color: #F59E0B; }
    .an-pcard.is-urgent { border-left-color: #DC3545; }
    .an-pcard-title { font-weight: 700; color: #17253A; font-size: 15px; margin: 8px 0 4px; word-break: break-word; }
    .an-pcard-text { font-size: 13.5px; color: #4B5A70; white-space: pre-line; word-break: break-word; }
    .an-pcard-meta { font-size: 12px; color: #8994A5; margin-top: 10px; }

    /* Details */
    .an-dt { font-size: 12px; color: #8994A5; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
    .an-dd { font-size: 14.5px; color: #17253A; margin-bottom: 14px; word-break: break-word; }
    .an-message-box { background: #F8FAFB; border-radius: 12px; padding: 14px 16px; font-size: 14.5px; color: #4B5A70; white-space: pre-line; word-break: break-word; margin-bottom: 18px; }

    /* Keep footer buttons visible when a form wraps a scrollable modal */
    .modal-dialog-scrollable .modal-content > form { display: flex; flex-direction: column; min-height: 0; max-height: 100%; overflow: hidden; }
    .modal-dialog-scrollable .modal-content > form > .modal-body { overflow-y: auto; }

</style>
@endpush


@section('content')

@php
    $cards = [
        'all'       => ['All',       'bi-megaphone',        '#E6F8FA', '#08BBD0'],
        'live'      => ['Live',      'bi-broadcast',        '#E8F7EE', '#1E8A50'],
        'scheduled' => ['Scheduled', 'bi-clock-history',    '#E8F0FE', '#2F6FDB'],
        'draft'     => ['Drafts',    'bi-pencil-square',    '#EEF1F4', '#4B5A70'],
        'auto'      => ['Automatic', 'bi-lightning-charge', '#F1ECFC', '#6B45C9'],
        'expired'   => ['Expired',   'bi-archive',          '#F5F6F8', '#8994A5'],
    ];
@endphp


{{-- Header --}}
<div class="an-head">
    <div>
        <h1 class="an-title">Announcements</h1>
        <p class="an-sub">
            Post notices to students and bus drivers. Automatic notices are posted when a bus goes out of service,
            a schedule is cancelled, a route changes or a driver's assignments change.
        </p>
    </div>

    <button type="button" class="btn an-btn-primary" data-an="add">
        <i class="bi bi-plus-lg"></i> New Announcement
    </button>
</div>


{{-- Flash messages --}}
@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $class)
    @if (session($key))
        <div class="alert alert-{{ $class }} alert-dismissible fade show an-alert" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach


{{-- Summary cards (also filters) --}}
<div class="an-cards">
    @foreach ($cards as $key => [$label, $icon, $bg, $color])
        <a
            href="{{ route('announcements.index', array_filter([
                'filter'   => $key === 'all' ? null : $key,
                'q'        => $search !== '' ? $search : null,
                'audience' => $audience,
                'category' => $category,
            ])) }}"
            class="an-card {{ $filter === $key ? 'active' : '' }}"
        >
            <div class="an-card-icon" style="background: {{ $bg }}; color: {{ $color }};">
                <i class="bi {{ $icon }}"></i>
            </div>
            <div>
                <div class="an-card-value">{{ $summary[$key] }}</div>
                <div class="an-card-label">{{ $label }}</div>
            </div>
        </a>
    @endforeach
</div>


{{-- Search and filters --}}
<div class="an-box an-filter">
    <form method="GET" action="{{ route('announcements.index') }}" class="row g-2 align-items-center">

        @if ($filter !== 'all')
            <input type="hidden" name="filter" value="{{ $filter }}">
        @endif

        <div class="col-lg-5">
            <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search title or message">
        </div>

        <div class="col-lg-2 col-md-4">
            <select name="audience" class="form-select">
                <option value="">All audiences</option>
                @foreach ($audiences as $value => $label)
                    <option value="{{ $value }}" @selected($audience === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-3 col-md-4">
            <select name="category" class="form-select">
                <option value="">All categories</option>
                @foreach ($categories as $value)
                    <option value="{{ $value }}" @selected($category === $value)>{{ $value }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-2 col-md-4 d-flex gap-2">
            <button type="submit" class="btn an-btn-primary flex-fill justify-content-center">
                <i class="bi bi-search"></i> Search
            </button>
            <a href="{{ route('announcements.index') }}" class="btn an-btn-light" title="Reset">
                <i class="bi bi-x-lg"></i>
            </a>
        </div>

    </form>
</div>


{{-- Table --}}
<div class="an-box an-box-table">
    <div class="table-responsive">
        <table class="table an-table align-middle">
            <thead>
                <tr>
                    <th>Announcement</th>
                    <th>Audience</th>
                    <th>Category</th>
                    <th>Source</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($announcements as $announcement)
                    @php $d = $details[$announcement->AnnouncementID]; @endphp

                    <tr>
                        <td>
                            <div class="an-item-title">
                                {{ $d['title'] }}
                                @if ($d['priority'] !== 'Normal')
                                    <span class="an-chip {{ $d['priorityClass'] }}">
                                        <i class="bi bi-exclamation-circle"></i> {{ $d['priority'] }}
                                    </span>
                                @endif
                            </div>
                            <div class="an-item-text">{{ $d['excerpt'] }}</div>

                            @if ($d['bus'] || $d['schedule'])
                                <div class="an-item-meta">
                                    @if ($d['bus'])
                                        <span class="an-chip an-c-grey"><i class="bi bi-bus-front"></i> {{ $d['bus'] }}</span>
                                    @endif
                                    @if ($d['schedule'])
                                        <span class="an-chip an-c-grey"><i class="bi bi-calendar3"></i> {{ $d['schedule'] }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>

                        <td>
                            <span class="an-aud-cell">
                                <i class="bi {{ $d['audienceIcon'] }}"></i> {{ $d['audienceLabel'] }}
                            </span>
                            @if ($d['targetName'])
                                <div class="an-note">Only {{ $d['targetName'] }}</div>
                            @endif
                        </td>

                        <td>
                            <span class="an-chip {{ $d['categoryClass'] }}">{{ $d['category'] }}</span>
                        </td>

                        <td>
                            @if ($d['source'] === 'Automatic')
                                <span class="an-chip an-c-purple"><i class="bi bi-lightning-charge"></i> Auto</span>
                                <div class="an-note">{{ $d['trigger'] }}</div>
                            @else
                                <span class="an-chip an-c-grey"><i class="bi bi-pencil"></i> Manual</span>
                                <div class="an-note">{{ $d['createdBy'] }}</div>
                            @endif
                        </td>

                        <td>
                            <span class="an-chip {{ $d['stateClass'] }}">{{ $d['state'] }}</span>
                            <div class="an-note">{{ $d['stateNote'] }}</div>
                        </td>

                        <td class="text-end">
                            <div class="an-actions">
                                <button type="button" class="an-icon an-icon-blue" title="View" data-an="view" data-id="{{ $d['id'] }}">
                                    <i class="bi bi-eye"></i>
                                </button>

                                <button type="button" class="an-icon" title="Edit" data-an="edit" data-id="{{ $d['id'] }}">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                @if ($d['state'] === 'Draft')
                                    <form method="POST" action="{{ $d['publishUrl'] }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="an-icon an-icon-green" title="Publish">
                                            <i class="bi bi-send"></i>
                                        </button>
                                    </form>
                                @elseif (in_array($d['state'], ['Live', 'Scheduled'], true))
                                    <form method="POST" action="{{ $d['unpublishUrl'] }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="an-icon an-icon-amber" title="Withdraw (back to draft)">
                                            <i class="bi bi-eye-slash"></i>
                                        </button>
                                    </form>
                                @endif

                                <button type="button" class="an-icon an-icon-red" title="Delete" data-an="delete" data-id="{{ $d['id'] }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="an-empty">
                                <i class="bi bi-megaphone"></i>
                                <div class="an-empty-title">No announcements found</div>
                                <div>Create one with "New Announcement", or change the filters.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end">
    {{ $announcements->links('pagination::bootstrap-5') }}
</div>



{{-- ==========================================================
     ADD / EDIT MODAL
=========================================================== --}}
<div class="modal fade" id="annFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content an-modal">
            <form id="annForm" method="POST" action="{{ route('announcements.store') }}">
                @csrf
                <input type="hidden" name="_method" id="annMethod" value="PUT" disabled>
                <input type="hidden" name="edit_announcement_id" id="annId" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="annFormHeading">New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="annErrors" class="alert alert-danger an-alert d-none"></div>
                    <div id="annAutoNote" class="an-auto-note d-none"></div>

                    <div class="row g-4">

                        {{-- Fields --}}
                        <div class="col-lg-7">

                            <div class="mb-3">
                                <label class="form-label" for="fTitle">
                                    Title <span class="an-count" id="fTitleCount">0/120</span>
                                </label>
                                <input type="text" class="form-control" id="fTitle" name="Title" maxlength="120" required
                                       placeholder="e.g. No shuttle service on Friday afternoon">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="fMessage">
                                    Message <span class="an-count" id="fMessageCount">0/1000</span>
                                </label>
                                <textarea class="form-control" id="fMessage" name="Message" rows="5" maxlength="1000" required
                                          placeholder="Write what students or drivers need to know."></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fCategory">Category</label>
                                    <select class="form-select" id="fCategory" name="Category">
                                        @foreach ($categories as $value)
                                            <option value="{{ $value }}">{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fPriority">Priority</label>
                                    <select class="form-select" id="fPriority" name="Priority">
                                        @foreach ($priorities as $value)
                                            <option value="{{ $value }}">{{ $value }}</option>
                                        @endforeach
                                    </select>
                                    <div class="an-help">Urgent notices show first in the app.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Who should see it?</label>
                                <div class="an-aud">
                                    @foreach ($audiences as $value => $label)
                                        <input type="radio" class="btn-check" name="Audience" id="aud-{{ $value }}"
                                               value="{{ $value }}" autocomplete="off" @checked($value === 'all')>
                                        <label class="btn" for="aud-{{ $value }}">
                                            <i class="bi {{ $audienceIcons[$value] }}"></i> {{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mb-3 d-none" id="fTargetWrap">
                                <label class="form-label" for="fTarget">Driver</label>
                                <select class="form-select" id="fTarget" name="TargetUserID">
                                    <option value="">All bus drivers</option>
                                    @foreach ($drivers as $driver)
                                        <option value="{{ $driver->UserID }}">
                                            {{ $driver->UserName }}{{ ($driver->AccountStatus ?? 'Active') !== 'Active' ? ' (Inactive)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="an-help">Leave as "All bus drivers", or pick one driver.</div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fPublishAt">Publish at</label>
                                    <input type="datetime-local" class="form-control" id="fPublishAt" name="PublishAt">
                                    <div class="an-help">Empty = as soon as you press Publish.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fExpireAt">Expire at</label>
                                    <input type="datetime-local" class="form-control" id="fExpireAt" name="ExpireAt">
                                    <div class="an-help">Empty = shown until you withdraw it.</div>
                                </div>
                            </div>

                        </div>

                        {{-- Preview --}}
                        <div class="col-lg-5">
                            <div class="an-preview-label">Preview in the app</div>
                            <div class="an-phone">
                                <div class="an-phone-head">
                                    <i class="bi bi-megaphone"></i> Announcements
                                </div>
                                <div class="an-phone-body">
                                    <div class="an-pcard" id="pvCard">
                                        <div class="d-flex gap-2 flex-wrap">
                                            <span class="an-chip an-c-grey" id="pvCategory">General</span>
                                            <span class="an-chip d-none" id="pvPriority"></span>
                                        </div>
                                        <div class="an-pcard-title" id="pvTitle">Announcement title</div>
                                        <div class="an-pcard-text" id="pvText">Your message will appear here.</div>
                                        <div class="an-pcard-meta" id="pvMeta">Just now · To: Everyone</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn an-btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="action" value="draft" class="btn an-btn-light">
                        <i class="bi bi-file-earmark"></i> Save as Draft
                    </button>
                    <button type="submit" name="action" value="publish" class="btn an-btn-primary" id="annPublishBtn">
                        <i class="bi bi-send"></i> Publish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>



{{-- ==========================================================
     DETAILS MODAL
=========================================================== --}}
<div class="modal fade" id="annDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content an-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="dTitle">Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex gap-2 flex-wrap mb-3" id="dChips"></div>
                <div class="an-message-box" id="dMessage"></div>
                <div class="row" id="dRows"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn an-btn-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn an-btn-primary" id="dEditBtn" data-an="edit" data-id="">
                    <i class="bi bi-pencil"></i> Edit
                </button>
            </div>
        </div>
    </div>
</div>



{{-- ==========================================================
     DELETE MODAL
=========================================================== --}}
<div class="modal fade" id="annDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content an-modal">
            <form id="annDeleteForm" method="POST" action="">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title">Delete Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="font-size: 14.5px;">
                    Delete <strong id="annDeleteName"></strong>? Students and drivers will no longer see it.
                    If you may need it again, withdraw it instead.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn an-btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" style="border-radius: 10px; font-weight: 600;">
                        <i class="bi bi-trash"></i> Delete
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

    const ANN = @json($details);
    const FORM_OLD = @json($formOld);
    const CLASSES = @json($classes);
    const AUDIENCES = @json($audiences);
    const STORE_URL = @json(route('announcements.store'));

    const $ = (id) => document.getElementById(id);

    const formEl = $('annFormModal');
    const formModal = new bootstrap.Modal(formEl);
    const detailsEl = $('annDetailsModal');
    const detailsModal = new bootstrap.Modal(detailsEl);
    const deleteModal = new bootstrap.Modal($('annDeleteModal'));

    const f = {
        form: $('annForm'),
        method: $('annMethod'),
        id: $('annId'),
        heading: $('annFormHeading'),
        autoNote: $('annAutoNote'),
        errors: $('annErrors'),
        title: $('fTitle'),
        message: $('fMessage'),
        category: $('fCategory'),
        priority: $('fPriority'),
        target: $('fTarget'),
        targetWrap: $('fTargetWrap'),
        publishAt: $('fPublishAt'),
        expireAt: $('fExpireAt'),
        titleCount: $('fTitleCount'),
        messageCount: $('fMessageCount'),
        publishBtn: $('annPublishBtn'),
    };

    const pv = {
        card: $('pvCard'),
        category: $('pvCategory'),
        priority: $('pvPriority'),
        title: $('pvTitle'),
        text: $('pvText'),
        meta: $('pvMeta'),
    };

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    function audienceValue() {
        const checked = f.form.querySelector('input[name="Audience"]:checked');
        return checked ? checked.value : 'all';
    }

    function setAudience(value) {
        const radio = f.form.querySelector('input[name="Audience"][value="' + value + '"]')
            || f.form.querySelector('input[name="Audience"][value="all"]');
        radio.checked = true;
    }

    function toggleTarget() {
        const isDriver = audienceValue() === 'bus_driver';
        f.targetWrap.classList.toggle('d-none', !isDriver);
        if (!isDriver) {
            f.target.value = '';
        }
    }

    function niceDate(value) {
        if (!value) return '';
        const d = new Date(value);
        if (isNaN(d)) return value;
        return d.toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    }

    function updatePreview() {
        const priority = f.priority.value;

        pv.title.textContent = f.title.value.trim() || 'Announcement title';
        pv.text.textContent = f.message.value.trim() || 'Your message will appear here.';

        pv.category.textContent = f.category.value;
        pv.category.className = 'an-chip ' + (CLASSES.category[f.category.value] || 'an-c-grey');

        pv.priority.textContent = priority;
        pv.priority.className = 'an-chip ' + (CLASSES.priority[priority] || 'an-c-grey') + (priority === 'Normal' ? ' d-none' : '');

        pv.card.className = 'an-pcard'
            + (priority === 'Urgent' ? ' is-urgent' : priority === 'Important' ? ' is-important' : '');

        let who = AUDIENCES[audienceValue()] || 'Everyone';
        if (audienceValue() === 'bus_driver' && f.target.value) {
            who = f.target.options[f.target.selectedIndex].text.replace(' (Inactive)', '').trim();
        }

        pv.meta.textContent = (f.publishAt.value ? niceDate(f.publishAt.value) : 'Just now') + ' · To: ' + who;

        f.titleCount.textContent = f.title.value.length + '/120';
        f.messageCount.textContent = f.message.value.length + '/1000';
    }

    function clearErrors() {
        f.errors.classList.add('d-none');
        f.errors.innerHTML = '';
        f.form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    function showErrors(errors) {
        const list = [];

        Object.keys(errors || {}).forEach(function (key) {
            (errors[key] || []).forEach((message) => list.push(message));

            const input = f.form.querySelector('[name="' + key + '"]');
            if (input && input.type !== 'radio') {
                input.classList.add('is-invalid');
            }
        });

        if (list.length) {
            f.errors.innerHTML = '<ul class="mb-0 ps-3">' + list.map((m) => '<li>' + esc(m) + '</li>').join('') + '</ul>';
            f.errors.classList.remove('d-none');
        }
    }

    function openForm(mode, values, action, id) {
        clearErrors();

        f.form.action = action;
        f.method.disabled = mode !== 'edit';
        f.id.value = mode === 'edit' ? id : '';
        f.heading.textContent = mode === 'edit' ? 'Edit Announcement' : 'New Announcement';

        f.title.value = values.title || '';
        f.message.value = values.message || '';
        f.category.value = values.category || 'General';
        f.priority.value = values.priority || 'Normal';
        setAudience(values.audience || 'all');
        f.target.value = values.targetId ? String(values.targetId) : '';
        f.publishAt.value = values.publishAt || '';
        f.expireAt.value = values.expireAt || '';

        if (values.source === 'Automatic') {
            f.autoNote.textContent = 'Created automatically (' + (values.trigger || 'system') + '). Your changes are kept.';
            f.autoNote.classList.remove('d-none');
        } else {
            f.autoNote.classList.add('d-none');
        }

        f.publishBtn.innerHTML = '<i class="bi bi-send"></i> ' + (mode === 'edit' ? 'Save & Publish' : 'Publish');

        toggleTarget();
        updatePreview();
        formModal.show();
    }

    function openDetails(id) {
        const a = ANN[id];
        if (!a) return;

        $('dTitle').textContent = a.title;

        let chips = '<span class="an-chip ' + esc(a.stateClass) + '">' + esc(a.state) + '</span>'
            + '<span class="an-chip ' + esc(a.categoryClass) + '">' + esc(a.category) + '</span>';
        if (a.priority !== 'Normal') {
            chips += '<span class="an-chip ' + esc(a.priorityClass) + '">' + esc(a.priority) + '</span>';
        }
        chips += a.source === 'Automatic'
            ? '<span class="an-chip an-c-purple"><i class="bi bi-lightning-charge"></i> Auto</span>'
            : '<span class="an-chip an-c-grey"><i class="bi bi-pencil"></i> Manual</span>';
        $('dChips').innerHTML = chips;

        $('dMessage').textContent = a.message;

        const rows = [
            ['Audience', a.audienceLabel + (a.targetName ? ' · only ' + a.targetName : '')],
            ['Status', a.stateNote],
            ['Publish at', a.publishText || 'When published'],
            ['Expires', a.expireText || 'Never (until withdrawn)'],
            ['Source', a.source === 'Automatic' ? 'Automatic · ' + a.trigger : 'Manual'],
            ['Created by', a.createdBy],
            ['Related bus', a.bus || '-'],
            ['Related schedule', a.schedule || '-'],
            ['Created', a.createdAt || '-'],
        ];

        $('dRows').innerHTML = rows.map((r) =>
            '<div class="col-sm-6"><div class="an-dt">' + esc(r[0]) + '</div><div class="an-dd">' + esc(r[1]) + '</div></div>'
        ).join('');

        $('dEditBtn').dataset.id = id;

        detailsModal.show();
    }

    // Buttons
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-an]');
        if (!btn) return;

        const action = btn.dataset.an;
        const id = btn.dataset.id;

        if (action === 'add') {
            openForm('add', {}, STORE_URL, null);
            return;
        }

        const a = ANN[id];
        if (!a) return;

        if (action === 'view') {
            openDetails(id);
        } else if (action === 'edit') {
            if (detailsEl.classList.contains('show')) {
                detailsEl.addEventListener('hidden.bs.modal', () => openForm('edit', a, a.updateUrl, id), { once: true });
                detailsModal.hide();
            } else {
                openForm('edit', a, a.updateUrl, id);
            }
        } else if (action === 'delete') {
            $('annDeleteForm').action = a.deleteUrl;
            $('annDeleteName').textContent = a.title;
            deleteModal.show();
        }
    });

    // Live preview
    ['input', 'change'].forEach(function (eventName) {
        f.form.addEventListener(eventName, function (e) {
            if (e.target.name === 'Audience') {
                toggleTarget();
            }
            updatePreview();
        });
    });

    // Reopen after a validation error
    if (FORM_OLD) {
        const base = FORM_OLD.mode === 'edit' ? Object.assign({}, ANN[FORM_OLD.id] || {}) : {};
        openForm(FORM_OLD.mode, Object.assign(base, FORM_OLD), FORM_OLD.action, FORM_OLD.id);
        showErrors(FORM_OLD.errors);
    }

});
</script>
@endpush