@extends('layouts.admin')

@section('title', 'Import Bus Schedule')

@section('page-title', 'Import Bus Schedule')


@push('styles')
<style>
    .imp-card { background:#FFFFFF; border:1px solid #E7EBEF; border-radius:18px; padding:28px; box-shadow:0 4px 16px rgba(23,37,58,.04); }
    .imp-header { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:22px; flex-wrap:wrap; }
    .imp-header h4 { margin:0; color:#17253A; font-size:21px; font-weight:700; }
    .imp-header p { margin:6px 0 0; color:#8994A5; font-size:14px; }
    .imp-actions { display:flex; gap:10px; flex-wrap:wrap; }
    .imp-alert { border:none; border-radius:12px; font-size:14px; }

    .btn-sr { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 20px; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; border:1px solid transparent; transition:.2s ease; }
    .btn-sr-primary { background:#08BBD0; color:#FFFFFF; }
    .btn-sr-primary:hover { background:#2C7C96; color:#FFFFFF; }
    .btn-sr-primary:disabled { background:#B8C2CC; cursor:not-allowed; }
    .btn-sr-light { background:#FFFFFF; color:#4B5A70; border-color:#DCE2E8; }
    .btn-sr-light:hover { background:#F5F7F9; color:#17253A; }

    .sum-grid { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:14px; margin-bottom:22px; }
    .sum-box { padding:16px 18px; border:1px solid #E7EBEF; border-radius:14px; }
    .sum-label { color:#8994A5; font-size:13px; font-weight:600; }
    .sum-value { color:#17253A; font-size:23px; font-weight:700; line-height:1.3; }
    .sum-new { border-color:#B9E7ED; background:#F2FCFD; }
    .sum-new .sum-value { color:#087F8E; }
    .sum-dup .sum-value { color:#6D7785; }
    .sum-err { border-color:#F2C1C1; background:#FFF8F8; }
    .sum-err .sum-value { color:#C0392B; }
    .sum-warn .sum-value { color:#A8730A; }

    .imp-table-wrap { overflow-x:auto; }
    .imp-table { width:100%; border-collapse:separate; border-spacing:0; }
    .imp-table thead th { padding:14px 16px; background:#F5F7F9; color:#8994A5; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; border-bottom:1px solid #E7EBEF; white-space:nowrap; }
    .imp-table tbody td { padding:15px 16px; color:#4B5A70; font-size:14.5px; border-bottom:1px solid #EEF1F4; vertical-align:top; }
    .imp-table tbody tr.is-error { background:#FFFAFA; }
    .imp-table tbody tr.is-duplicate { opacity:.7; }
    .row-no { color:#8994A5; font-size:13px; }
    .day-name { color:#17253A; font-weight:700; white-space:nowrap; }
    .time { color:#2C7C96; font-weight:600; white-space:nowrap; }
    .time small { color:#8994A5; font-weight:500; font-size:12px; }
    .route { line-height:1.6; }
    .route .arrow { color:#08BBD0; margin:0 4px; }
    .plate { display:inline-block; padding:4px 10px; border-radius:8px; background:#17253A; color:#FFFFFF; font-size:13px; font-weight:700; letter-spacing:.6px; white-space:nowrap; }

    .badge-sr { display:inline-flex; align-items:center; gap:6px; padding:6px 11px; border-radius:20px; font-size:13px; font-weight:600; white-space:nowrap; }
    .b-new { background:#E7F8FA; color:#087F8E; }
    .b-dup { background:#F0F2F5; color:#6D7785; }
    .b-err { background:#FFF0F0; color:#C0392B; }
    .b-nobus { background:#FFF6E5; color:#A8730A; }
    .b-inactive { background:#F0F2F5; color:#6D7785; }
    .note { margin-top:6px; font-size:13px; }
    .note-err { color:#C0392B; }
    .note-warn { color:#A8730A; }
    .note-dup { color:#8994A5; }

    .imp-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:24px; padding-top:20px; border-top:1px solid #E7EBEF; flex-wrap:wrap; }

    @media (max-width: 991px) { .sum-grid { grid-template-columns:repeat(2, minmax(0,1fr)); } }
</style>
@endpush


@section('content')

<div class="container-fluid px-0">

    @if (session('error'))
        <div class="alert alert-danger imp-alert alert-dismissible fade show" role="alert">
            <i class="bi bi-x-circle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="imp-card">

        <div class="imp-header">
            <div>
                <h4>Import Preview</h4>
                <p>
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>{{ $import['fileName'] }}
                    · Default trip length {{ $import['tripLength'] }} min.
                    Nothing is saved until you click Import.
                </p>
            </div>

            <div class="imp-actions">
                <form method="POST" action="{{ route('schedules.import.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-sr btn-sr-light"><i class="bi bi-x-lg"></i> Discard</button>
                </form>

                <form method="POST" action="{{ route('schedules.import.confirm') }}">
                    @csrf
                    <button type="submit" class="btn-sr btn-sr-primary" @disabled($summary['new'] === 0)>
                        <i class="bi bi-cloud-upload"></i> Import {{ $summary['new'] }} new schedule(s)
                    </button>
                </form>
            </div>
        </div>

        @if ($import['tooMany'])
            <div class="alert alert-warning imp-alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>Only the first 500 rows were read. Split the file and import the rest separately.
            </div>
        @endif

        <div class="sum-grid">
            <div class="sum-box">
                <div class="sum-label">Rows read</div>
                <div class="sum-value">{{ $summary['rows'] }}</div>
            </div>
            <div class="sum-box sum-new">
                <div class="sum-label">New schedules</div>
                <div class="sum-value">{{ $summary['new'] }}</div>
            </div>
            <div class="sum-box sum-dup">
                <div class="sum-label">Duplicates (skipped)</div>
                <div class="sum-value">{{ $summary['duplicate'] }}</div>
            </div>
            <div class="sum-box sum-err">
                <div class="sum-label">Errors (skipped)</div>
                <div class="sum-value">{{ $summary['error'] }}</div>
            </div>
            <div class="sum-box sum-warn">
                <div class="sum-label">With warnings</div>
                <div class="sum-value">{{ $summary['warning'] }}</div>
            </div>
        </div>

        <div class="imp-table-wrap">
            <table class="imp-table">
                <thead>
                    <tr>
                        <th>Row</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Route (stops in order)</th>
                        <th>Planned Bus</th>
                        <th>Result</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($items as $item)
                        <tr class="{{ $item['state'] === 'error' ? 'is-error' : ($item['state'] === 'duplicate' ? 'is-duplicate' : '') }}">

                            <td><span class="row-no">#{{ $item['row'] }}</span></td>

                            <td><span class="day-name">{{ $item['day'] }}</span></td>

                            <td>
                                <span class="time">
                                    {{ $item['start'] ?? '--:--' }} – {{ $item['end'] ?? '--:--' }}
                                    @if ($item['endDefaulted'])
                                        <br><small>end = default</small>
                                    @endif
                                </span>
                            </td>

                            <td class="route">
                                @if (count($item['stops']))
                                    @foreach ($item['stops'] as $stop)
                                        {{ $stop }}@if (! $loop->last)<span class="arrow">→</span>@endif
                                    @endforeach
                                    <div class="row-no">{{ count($item['stops']) }} stops</div>
                                @else
                                    <span class="row-no">-</span>
                                @endif
                            </td>

                            <td>
                                @if ($item['busPlate'])
                                    <span class="plate">{{ $item['busPlate'] }}</span>
                                @else
                                    <span class="badge-sr b-nobus"><i class="bi bi-shuffle"></i> No fixed bus</span>
                                @endif
                            </td>

                            <td>
                                @if ($item['state'] === 'new')
                                    <span class="badge-sr b-new"><i class="bi bi-plus-circle"></i> New</span>
                                    @if ($item['status'] === 'Inactive')
                                        <span class="badge-sr b-inactive">Inactive</span>
                                    @endif
                                @elseif ($item['state'] === 'duplicate')
                                    <span class="badge-sr b-dup"><i class="bi bi-files"></i> Duplicate</span>
                                    <div class="note note-dup">{{ $item['duplicateOf'] }}</div>
                                @else
                                    <span class="badge-sr b-err"><i class="bi bi-x-circle"></i> Error</span>
                                    @foreach ($item['errors'] as $error)
                                        <div class="note note-err">{{ $error }}</div>
                                    @endforeach
                                @endif

                                @foreach ($item['warnings'] as $warning)
                                    <div class="note note-warn"><i class="bi bi-exclamation-triangle me-1"></i>{{ $warning }}</div>
                                @endforeach
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="imp-footer">
            <a href="{{ route('schedules.index') }}" class="btn-sr btn-sr-light"><i class="bi bi-arrow-left"></i> Back to schedules</a>

            <form method="POST" action="{{ route('schedules.import.confirm') }}">
                @csrf
                <button type="submit" class="btn-sr btn-sr-primary" @disabled($summary['new'] === 0)>
                    <i class="bi bi-cloud-upload"></i> Import {{ $summary['new'] }} new schedule(s)
                </button>
            </form>
        </div>

    </div>
</div>

@endsection