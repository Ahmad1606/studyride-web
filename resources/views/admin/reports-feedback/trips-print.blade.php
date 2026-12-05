<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $rangeLabel }}</title>
    <style>
        @page { size: A4 {{ $singleTrip ? 'portrait' : 'landscape' }}; margin: 12mm; }

        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f7f9; color: #17253a; font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; }

        .toolbar { position: sticky; top: 0; z-index: 10; background: #17253a; padding: 10px; text-align: center; }
        .toolbar button { border: none; border-radius: 6px; padding: 8px 18px; margin: 0 4px; font-size: 14px; font-weight: 600; cursor: pointer; background: #08bbd0; color: #fff; }
        .toolbar button.secondary { background: #4b5a70; }

        .page { max-width: {{ $singleTrip ? '210mm' : '297mm' }}; margin: 16px auto; background: #fff; padding: 14mm; box-shadow: 0 2px 12px rgba(23, 37, 58, .08); }

        .report-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; border-bottom: 3px solid #08bbd0; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 22px; font-weight: 800; }
        .brand span { color: #08bbd0; }
        .meta { text-align: right; color: #4b5a70; font-size: 11px; line-height: 1.6; }
        h1 { font-size: 17px; margin: 0 0 2px; color: #17253a; }
        h2 { font-size: 14px; margin: 0 0 6px; }
        .muted { color: #8994a5; }
        .notice { background: #fff4df; border: 1px solid #f3d9a4; padding: 6px 10px; border-radius: 6px; margin-bottom: 10px; }

        .summary { display: flex; gap: 8px; margin-bottom: 14px; }
        .summary div { flex: 1; border: 1px solid #dfe5ea; border-radius: 6px; padding: 8px 10px; }
        .summary strong { display: block; font-size: 18px; }
        .summary span { color: #4b5a70; font-size: 10.5px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #dfe5ea; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #eef9fb; font-size: 10px; text-transform: uppercase; letter-spacing: .3px; }
        tr { page-break-inside: avoid; }
        .center { text-align: center; }

        .trip-section { margin-top: 18px; }
        .trip-section.break { page-break-before: always; }
        .trip-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px 16px; margin-bottom: 8px; font-size: 11.5px; }
        .trip-info .full { grid-column: 1 / -1; }

        .signature { display: flex; gap: 40px; margin-top: 36px; }
        .signature div { flex: 1; border-top: 1px solid #17253a; padding-top: 4px; font-size: 11px; color: #4b5a70; }

        .footer { margin-top: 18px; font-size: 10px; color: #8994a5; text-align: center; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { margin: 0; padding: 0; max-width: none; box-shadow: none; }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <button type="button" class="secondary" onclick="window.close()">Close</button>
    </div>

    <div class="page">

        <div class="report-head">
            <div>
                <div class="brand">Study<span>Ride</span></div>
                <div class="muted">UMPSA Shuttle Bus Service</div>
            </div>
            <div class="meta">
                <h1>{{ $title }}</h1>
                {{ $rangeLabel }}<br>
                @if (!empty($filterLabels))
                    {{ implode(' · ', $filterLabels) }}<br>
                @endif
                Generated {{ $generatedAt }} by {{ $generatedBy }}
            </div>
        </div>

        @if ($notice)
            <div class="notice">{{ $notice }}</div>
        @endif

        {{-- Day / range report --}}
        @if (!$singleTrip)

            <div class="summary">
                <div><strong>{{ $summary['trips'] }}</strong><span>Trips ({{ $summary['completed'] }} completed, {{ $summary['running'] }} running)</span></div>
                <div><strong>{{ $summary['boardings'] }}</strong><span>Student boardings</span></div>
                <div><strong>{{ $summary['students'] }}</strong><span>Unique students</span></div>
                <div><strong>{{ $summary['avg_rating'] !== null ? number_format($summary['avg_rating'], 1) : '-' }}</strong><span>Average rating ({{ $summary['ratings'] }})</span></div>
                <div><strong>{{ $summary['reports'] }}</strong><span>Issue reports</span></div>
            </div>

            @if ($trips->isEmpty())
                <p class="muted">No trips found for this period.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th class="center">#</th>
                            @if ($multiDay)<th>Date</th>@endif
                            <th>Time</th>
                            <th>Schedule</th>
                            <th>Bus</th>
                            <th>Driver</th>
                            <th>Route</th>
                            <th class="center">Students</th>
                            <th class="center">Rating</th>
                            <th class="center">Issues</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($trips as $trip)
                            <tr>
                                <td class="center">{{ $loop->iteration }}</td>
                                @if ($multiDay)<td>{{ $trip['date'] }}</td>@endif
                                <td>{{ $trip['started'] }} – {{ $trip['ended'] ?? 'running' }}@if ($trip['duration'])<br><span class="muted">{{ $trip['duration'] }}</span>@endif</td>
                                <td>{{ $trip['schedule'] }}<br><span class="muted">Trip #{{ $trip['id'] }}</span></td>
                                <td>{{ $trip['plate'] }}</td>
                                <td>{{ $trip['driver'] }}</td>
                                <td>{{ implode(' → ', $trip['stops']) ?: '-' }}</td>
                                <td class="center">{{ $trip['students_count'] }}@if ($trip['capacity']) / {{ $trip['capacity'] }}@endif</td>
                                <td class="center">{{ $trip['rating_avg'] ?? '-' }}</td>
                                <td class="center">{{ $trip['reports_count'] }}</td>
                                <td>{{ $trip['status_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

        @endif

        {{-- Student list per trip --}}
        @if ($showStudents)
            @foreach ($trips as $trip)
                <section class="trip-section {{ $singleTrip ? '' : 'break' }}">

                    <h2>Trip #{{ $trip['id'] }} · {{ $trip['plate'] }} · {{ $trip['schedule'] }}</h2>

                    <div class="trip-info">
                        <div><span class="muted">Date:</span> {{ $trip['date'] }}</div>
                        <div><span class="muted">Time:</span> {{ $trip['started'] }} – {{ $trip['ended'] ?? 'running' }}</div>
                        <div><span class="muted">Status:</span> {{ $trip['status_label'] }}</div>
                        <div><span class="muted">Bus:</span> {{ $trip['plate'] }}@if ($trip['capacity']) ({{ $trip['capacity'] }} seats)@endif</div>
                        <div><span class="muted">Driver:</span> {{ $trip['driver'] }}</div>
                        <div><span class="muted">Students:</span> {{ $trip['students_count'] }}</div>
                        <div class="full"><span class="muted">Route:</span> {{ implode(' → ', $trip['stops']) ?: '-' }}</div>
                    </div>

                    @if (empty($trip['students']))
                        <p class="muted">No students checked in on this trip.</p>
                    @else
                        <table>
                            <thead>
                                <tr>
                                    <th class="center" style="width:32px;">No</th>
                                    <th>Student Name</th>
                                    <th>Matric No</th>
                                    <th>Check-in Time</th>
                                    <th>Status</th>
                                    <th class="center">Rating</th>
                                    <th>Feedback</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($trip['students'] as $student)
                                    <tr>
                                        <td class="center">{{ $student['no'] }}</td>
                                        <td>{{ $student['name'] }}</td>
                                        <td>{{ $student['matric'] }}</td>
                                        <td>{{ $student['time'] }}</td>
                                        <td>{{ $student['status'] }}</td>
                                        <td class="center">{{ $student['rating'] ?? '-' }}</td>
                                        <td>{{ $student['comment'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    @if ($singleTrip)
                        <div class="signature">
                            <div>Driver: {{ $trip['driver'] }}</div>
                            <div>Verified by (Admin)</div>
                            <div>Date</div>
                        </div>
                    @endif
                </section>
            @endforeach
        @endif

        <div class="footer">
            StudyRide · UMPSA Shuttle Bus Service · Generated {{ $generatedAt }}
        </div>
    </div>

</body>
</html>