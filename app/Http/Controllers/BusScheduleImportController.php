<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BusScheduleImportController extends Controller
{
    protected const SESSION_KEY = 'schedule_import';

    protected const MAX_ROWS = 500;

    protected const DAY_ALIASES = [
        'monday' => 'Monday', 'mon' => 'Monday', 'isnin' => 'Monday',
        'tuesday' => 'Tuesday', 'tue' => 'Tuesday', 'tues' => 'Tuesday', 'selasa' => 'Tuesday',
        'wednesday' => 'Wednesday', 'wed' => 'Wednesday', 'rabu' => 'Wednesday',
        'thursday' => 'Thursday', 'thu' => 'Thursday', 'thur' => 'Thursday', 'thurs' => 'Thursday', 'khamis' => 'Thursday',
        'friday' => 'Friday', 'fri' => 'Friday', 'jumaat' => 'Friday', 'jumat' => 'Friday',
        'saturday' => 'Saturday', 'sat' => 'Saturday', 'sabtu' => 'Saturday',
        'sunday' => 'Sunday', 'sun' => 'Sunday', 'ahad' => 'Sunday', 'minggu' => 'Sunday',
    ];

    // Header text is lower-cased and stripped of non-letters before matching
    protected const HEADER_ALIASES = [
        'day' => ['day', 'days', 'hari', 'haridays', 'haridays'],
        'start' => ['starttime', 'start', 'time', 'masa', 'masatime', 'departuretime'],
        'end' => ['endtime', 'end', 'arrivaltime', 'tamat'],
        'departure' => ['departure', 'from', 'pelepasan', 'pelepasandeparture'],
        'arrival' => ['arrival', 'to', 'ketibaan', 'ketibaanarrival'],
        'bus' => ['plannedbus', 'bus', 'busplate', 'busplateno', 'plate', 'platno'],
        'status' => ['status'],
    ];

    // Sem 1 2026/2027 Pekan timetable (28 Sep - 13 Nov 2026), used to pre-fill the template
    protected const SAMPLE_ROWS = [
        ['Monday - Thursday', '07:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Monday - Thursday', '09:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Monday - Thursday', '12:30', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Monday - Thursday', '13:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Monday - Thursday', '14:15', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Monday - Thursday', '15:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Monday - Thursday', '16:15', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Monday - Thursday', '18:30', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Monday - Thursday', '19:00', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Monday - Thursday', '21:00', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '07:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Friday', '09:15', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Friday', '10:30', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Friday', '12:15', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Friday', '12:15', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '12:30', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '12:45', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '13:00', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '14:00', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '14:15', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '14:30', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Friday', '14:30', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '14:45', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '15:30', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Friday', '18:30', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Friday', '19:00', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '20:00', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Friday', '19:45', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Friday', '21:00', 'MASJID UMPSA PEKAN', 'PAP'],
        ['Saturday', '08:00', 'DHUAM', 'FTKMA - FTKEE - FTKPM - PBM - FKOM - PAP'],
        ['Saturday', '17:00', 'PAP - FTKMA - FTKEE - FTKPM - PBM - FKOM', 'DHUAM'],
        ['Saturday', '19:00', 'PAP', 'MASJID UMPSA PEKAN'],
        ['Saturday', '21:00', 'MASJID UMPSA PEKAN', 'PAP'],
    ];


    /**
     * Download the Excel template (pre-filled timetable + valid stops and buses).
     */
    public function template()
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Timetable
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Timetable');

        $sheet->fromArray(
            ['Day', 'Start Time', 'End Time', 'Departure', 'Arrival', 'Planned Bus', 'Status'],
            null,
            'A1'
        );

        $rows = array_map(
            fn ($r) => [$r[0], $r[1], '', $r[2], $r[3], '', 'Active'],
            self::SAMPLE_ROWS
        );

        $sheet->fromArray($rows, null, 'A2');

        $sheet->getStyle('B2:C' . (self::MAX_ROWS + 1))
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_TEXT);

        $this->styleHeader($sheet, 'A1:G1');
        $sheet->freezePane('A2');

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: valid stop names and In Service plates
        $lists = $spreadsheet->createSheet();
        $lists->setTitle('Stops & Buses');

        $lists->setCellValue('A1', 'Stop names (from Manage Bus Route)');
        $lists->setCellValue('C1', 'In Service bus plates');

        $stopNames = DB::table('routes')->orderBy('RouteName')->pluck('RouteName')->all();
        $plates = Bus::where('BusStatus', 'Active')->orderBy('BusPlateNo')->pluck('BusPlateNo')->all();

        foreach ($stopNames as $i => $name) {
            $lists->setCellValue('A' . ($i + 2), $name);
        }

        foreach ($plates as $i => $plate) {
            $lists->setCellValue('C' . ($i + 2), $plate);
        }

        $this->styleHeader($lists, 'A1');
        $this->styleHeader($lists, 'C1');
        $lists->getColumnDimension('A')->setAutoSize(true);
        $lists->getColumnDimension('C')->setAutoSize(true);

        // Sheet 3: guide
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Guide');

        $lines = [
            'HOW TO FILL THE TIMETABLE SHEET',
            '1. One row = one departure. Keep the header row exactly as it is.',
            '2. Day: Monday, Isnin, Fri, Jumaat ... A range like "Monday - Thursday" creates one schedule per day.',
            '   Leave Day empty to use the day from the row above.',
            '3. Start Time: 07:15 or 7:15 PM. End Time is optional; if empty, the default trip length chosen on upload is used.',
            '4. Departure and Arrival: stop names separated by " - ". The route is Departure stops followed by Arrival stops.',
            '   Leave BOTH empty to repeat the route from the row above.',
            '   Every stop name must exist in Manage Bus Route (see the "Stops & Buses" sheet).',
            '5. Planned Bus (optional): an In Service plate number. Empty = no fixed bus (driver selects at start).',
            '6. Status (optional): Active or Inactive. Empty = Active.',
            '7. Upload the file in Manage Bus Schedule > Import Excel. Nothing is saved until you confirm the preview.',
            '   Rows already in the system (same day, start time and route) are skipped.',
        ];

        foreach ($lines as $i => $line) {
            $guide->setCellValue('A' . ($i + 1), $line);
        }

        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $guide->getColumnDimension('A')->setWidth(120);

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'studyride_schedule_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }


    /**
     * Read the uploaded file and keep the parsed rows in the session for preview.
     */
    public function preview(Request $request)
    {
        $validated = $request->validateWithBag('importSchedule', [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'trip_length' => ['required', 'integer', 'min:5', 'max:240'],
        ], [
            'file.mimes' => 'Please upload an Excel (.xlsx, .xls) or .csv file.',
            'file.max' => 'The file must not be larger than 5 MB.',
        ], [
            'trip_length' => 'default trip length',
        ]);

        $file = $request->file('file');
        $tripLength = (int) $validated['trip_length'];

        $readerType = [
            'xlsx' => 'Xlsx',
            'xls' => 'Xls',
            'csv' => 'Csv',
            'txt' => 'Csv',
        ][strtolower($file->getClientOriginalExtension())] ?? null;

        if (! $readerType) {
            return $this->failUpload('Please upload an Excel (.xlsx, .xls) or .csv file.');
        }

        try {
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            return $this->failUpload('This file could not be read. Please use the downloaded template.');
        }

        $sheet = $spreadsheet->getSheetByName('Timetable') ?? $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, false, false);

        // Find the header row
        $map = null;
        $headerIndex = null;

        foreach (array_slice($rows, 0, 20, true) as $i => $row) {
            $candidate = $this->mapHeader($row);

            if (isset($candidate['day'], $candidate['start'], $candidate['departure'], $candidate['arrival'])) {
                $map = $candidate;
                $headerIndex = $i;
                break;
            }
        }

        if ($map === null) {
            return $this->failUpload('Header row not found. The sheet needs the columns Day, Start Time, Departure and Arrival. Download the template to see the format.');
        }

        $routeMap = $this->routeMap();
        $busMap = $this->busMap();
        $existing = $this->existingKeys();

        $items = [];
        $seen = [];
        $rowsRead = 0;
        $tooMany = false;

        $carryDay = '';
        $carryDeparture = '';
        $carryArrival = '';

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $i => $row) {
            $rowNo = $i + 1;

            $dayRaw = $this->cell($row, $map, 'day');
            $startRaw = $this->cell($row, $map, 'start');
            $endRaw = $this->cell($row, $map, 'end');
            $departureRaw = $this->cell($row, $map, 'departure');
            $arrivalRaw = $this->cell($row, $map, 'arrival');
            $busRaw = $this->cell($row, $map, 'bus');
            $statusRaw = $this->cell($row, $map, 'status');

            // Empty, title or footer row (e.g. "SHUTTLE HOTLINE ...")
            if ($startRaw === '' && $departureRaw === '' && $arrivalRaw === '') {
                continue;
            }

            if ($rowsRead >= self::MAX_ROWS) {
                $tooMany = true;
                break;
            }

            $rowsRead++;

            // Merged / blank cells repeat the value from the row above
            if ($dayRaw !== '') {
                $carryDay = (string) $dayRaw;
            }

            if ($departureRaw !== '' || $arrivalRaw !== '') {
                $carryDeparture = (string) $departureRaw;
                $carryArrival = (string) $arrivalRaw;
            } else {
                $departureRaw = $carryDeparture;
                $arrivalRaw = $carryArrival;
            }

            $dayText = $dayRaw !== '' ? (string) $dayRaw : $carryDay;

            $errors = [];
            $warnings = [];

            // Day(s)
            $days = $this->parseDays($dayText);

            if (! $days) {
                $errors[] = $dayText === '' ? 'Day is missing.' : 'Day "' . $dayText . '" is not recognised.';
            }

            // Times
            $start = $this->parseTime($startRaw);

            if (! $start) {
                $errors[] = $startRaw === '' ? 'Start time is missing.' : 'Start time "' . $startRaw . '" is not a valid time.';
            }

            $end = null;
            $endDefaulted = false;

            if ($endRaw !== '') {
                $end = $this->parseTime($endRaw);

                if (! $end) {
                    $errors[] = 'End time "' . $endRaw . '" is not a valid time.';
                }
            } elseif ($start) {
                $minutes = $this->toMinutes($start) + $tripLength;

                if ($minutes >= 1440) {
                    $errors[] = 'The default end time passes midnight. Enter an End Time for this row.';
                } else {
                    $end = $this->fromMinutes($minutes);
                    $endDefaulted = true;
                }
            }

            if ($start && $end && $this->toMinutes($end) <= $this->toMinutes($start)) {
                $errors[] = 'End time must be later than start time.';
            }

            // Stops
            [$stopNames, $routeIds, $unknown] = $this->resolveStops($departureRaw, $arrivalRaw, $routeMap);

            if ($unknown) {
                $errors[] = 'Unknown stop(s): ' . implode(', ', $unknown) . '. Add them in Manage Bus Route or fix the spelling.';
            } elseif (count($routeIds) < 2) {
                $errors[] = 'A trip needs at least 2 stops (departure and arrival).';
            }

            // Planned bus (optional)
            $busId = null;
            $busPlate = null;

            if ($busRaw !== '') {
                $bus = $busMap[$this->plateKey((string) $busRaw)] ?? null;

                if (! $bus) {
                    $warnings[] = 'Bus "' . $busRaw . '" was not found; imported as No fixed bus.';
                } elseif ($bus->BusStatus !== 'Active') {
                    $warnings[] = 'Bus ' . $bus->BusPlateNo . ' is Not in Service; imported as No fixed bus.';
                } else {
                    $busId = $bus->BusID;
                    $busPlate = $bus->BusPlateNo;
                }
            }

            // Status (optional)
            $status = 'Active';

            if ($statusRaw !== '') {
                $statusKey = strtolower(preg_replace('/\s+/', '', (string) $statusRaw));

                if (in_array($statusKey, ['inactive', 'tidakaktif', 'notactive'], true)) {
                    $status = 'Inactive';
                } elseif (! in_array($statusKey, ['active', 'aktif'], true)) {
                    $warnings[] = 'Status "' . $statusRaw . '" is not recognised; set to Active.';
                }
            }

            $base = [
                'row' => $rowNo,
                'start' => $start,
                'end' => $end,
                'endDefaulted' => $endDefaulted,
                'stops' => $stopNames,
                'routeIds' => $routeIds,
                'busId' => $busId,
                'busPlate' => $busPlate,
                'status' => $status,
                'warnings' => $warnings,
            ];

            if ($errors) {
                $items[] = $base + [
                    'day' => $dayText !== '' ? $dayText : '-',
                    'state' => 'error',
                    'errors' => $errors,
                    'duplicateOf' => null,
                ];

                continue;
            }

            foreach ($days as $day) {
                $key = $this->scheduleKey($day, $start, $routeIds);

                $item = $base + [
                    'day' => $day,
                    'state' => 'new',
                    'errors' => [],
                    'duplicateOf' => null,
                ];

                if (isset($existing[$key])) {
                    $item['state'] = 'duplicate';
                    $item['duplicateOf'] = 'Already in the system.';
                } elseif (isset($seen[$key])) {
                    $item['state'] = 'duplicate';
                    $item['duplicateOf'] = 'Same as row ' . $seen[$key] . ' in this file.';
                } else {
                    $seen[$key] = $rowNo;
                }

                $items[] = $item;
            }
        }

        if ($rowsRead === 0) {
            return $this->failUpload('No timetable rows were found under the header row.');
        }

        session()->put(self::SESSION_KEY, [
            'fileName' => $file->getClientOriginalName(),
            'tripLength' => $tripLength,
            'rowsRead' => $rowsRead,
            'tooMany' => $tooMany,
            'items' => $items,
        ]);

        return redirect()->route('schedules.import.show');
    }


    /**
     * Show the preview page.
     */
    public function show()
    {
        $import = session(self::SESSION_KEY);

        if (! $import) {
            return redirect()
                ->route('schedules.index')
                ->with('error', 'Please upload a timetable file first.');
        }

        $items = collect($import['items']);

        $summary = [
            'rows' => $import['rowsRead'],
            'new' => $items->where('state', 'new')->count(),
            'duplicate' => $items->where('state', 'duplicate')->count(),
            'error' => $items->where('state', 'error')->count(),
            'warning' => $items->filter(fn ($i) => count($i['warnings']) > 0)->count(),
        ];

        return view('admin.schedules.import', [
            'import' => $import,
            'items' => $items,
            'summary' => $summary,
        ]);
    }


    /**
     * Save the new schedules (and their stops) from the preview.
     */
    public function confirm()
    {
        $import = session(self::SESSION_KEY);

        if (! $import) {
            return redirect()
                ->route('schedules.index')
                ->with('error', 'The import preview has expired. Please upload the file again.');
        }

        $items = collect($import['items']);

        if ($items->where('state', 'new')->isEmpty()) {
            return redirect()
                ->route('schedules.import.show')
                ->with('error', 'There are no new schedules to import.');
        }

        $existing = $this->existingKeys();

        $created = 0;
        $stopsCreated = 0;
        $skippedNow = 0;

        DB::transaction(function () use ($items, &$existing, &$created, &$stopsCreated, &$skippedNow) {
            foreach ($items as $item) {
                if ($item['state'] !== 'new') {
                    continue;
                }

                $key = $this->scheduleKey($item['day'], $item['start'], $item['routeIds']);

                // Added by someone else since the preview
                if (isset($existing[$key])) {
                    $skippedNow++;
                    continue;
                }

                $schedule = BusSchedule::create([
                    'ScheduleName' => $item['day'] . ' ' . $item['start'] . '-' . $item['end'],
                    'Day' => $item['day'],
                    'StartTime' => $item['start'],
                    'EndTime' => $item['end'],
                    'Status' => $item['status'],
                    'BusID' => $item['busId'],
                ]);

                $now = now();
                $stopRows = [];

                foreach ($item['routeIds'] as $index => $routeId) {
                    $stopRows[] = [
                        'ScheduleID' => $schedule->ScheduleID,
                        'RouteID' => $routeId,
                        'RouteSequence' => $index + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('bus_routes')->insert($stopRows);

                $existing[$key] = true;
                $created++;
                $stopsCreated += count($stopRows);
            }
        });

        session()->forget(self::SESSION_KEY);

        $skipped = $items->where('state', 'duplicate')->count() + $skippedNow;
        $failed = $items->where('state', 'error')->count();

        $message = 'Imported ' . $created . ' schedule(s) with ' . $stopsCreated . ' stops.';

        if ($skipped || $failed) {
            $message .= ' Skipped ' . $skipped . ' duplicate(s) and ' . $failed . ' row(s) with errors.';
        }

        return redirect()
            ->route('schedules.index')
            ->with('success', $message);
    }


    /**
     * Discard the preview.
     */
    public function cancel()
    {
        session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('schedules.index')
            ->with('success', 'Import discarded. Nothing was saved.');
    }


    /* ================= Helpers ================= */

    protected function failUpload(string $message)
    {
        return redirect()
            ->route('schedules.index')
            ->withErrors(['file' => $message], 'importSchedule')
            ->withInput();
    }

    protected function styleHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '08BBD0']],
        ]);
    }

    protected function mapHeader(array $row): array
    {
        $map = [];

        foreach ($row as $col => $cell) {
            $key = preg_replace('/[^a-z]/', '', strtolower((string) $cell));

            if ($key === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (! isset($map[$field]) && in_array($key, $aliases, true)) {
                    $map[$field] = $col;
                    break;
                }
            }
        }

        return $map;
    }

    protected function cell(array $row, array $map, string $field)
    {
        if (! isset($map[$field])) {
            return '';
        }

        $value = $row[$map[$field]] ?? null;

        if ($value === null) {
            return '';
        }

        return is_string($value) ? trim($value) : $value;
    }

    protected function parseDays(string $text): array
    {
        $text = strtolower(trim($text));

        if ($text === '') {
            return [];
        }

        preg_match_all('/[a-z]+/', $text, $matches);

        $found = [];

        foreach ($matches[0] as $word) {
            if (isset(self::DAY_ALIASES[$word]) && ! in_array(self::DAY_ALIASES[$word], $found, true)) {
                $found[] = self::DAY_ALIASES[$word];
            }
        }

        // "Monday - Thursday" / "Isnin hingga Khamis" = range
        if (count($found) === 2 && preg_match('/-|–|\bto\b|\bhingga\b|\bsampai\b|\buntil\b/u', $text)) {
            $days = BusScheduleController::DAYS;
            $from = array_search($found[0], $days, true);
            $to = array_search($found[1], $days, true);

            if ($from < $to) {
                return array_slice($days, $from, $to - $from + 1);
            }
        }

        return $found;
    }

    /**
     * Accepts Excel time cells, "7:15", "07:15", "7.15", "7:15 PM". Returns "H:i" or null.
     */
    protected function parseTime($value): ?string
    {
        if ($value === '' || $value === null) {
            return null;
        }

        if (is_numeric($value)) {
            $number = (float) $value;

            if ($number >= 0 && $number < 1) {
                $minutes = (int) round($number * 1440);
            } elseif ($number >= 1 && $number < 24) {
                $hours = (int) floor($number);
                $mins = (int) round(($number - $hours) * 100);

                if ($mins > 59) {
                    return null;
                }

                $minutes = $hours * 60 + $mins;
            } else {
                $minutes = (int) round(($number - floor($number)) * 1440);
            }

            return $this->fromMinutes($minutes % 1440);
        }

        $text = strtolower(trim((string) $value));
        $text = str_replace(['a.m.', 'p.m.'], ['am', 'pm'], $text);

        if (preg_match('/^(\d{1,2})(?:[:.](\d{2}))?(?::\d{2})?\s*(am|pm)?$/', $text, $m)) {
            $hours = (int) $m[1];
            $mins = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $ampm = $m[3] ?? '';

            if ($ampm === '' && ! isset($m[2])) {
                return null; // a bare number like "7" is ambiguous
            }

            if ($ampm === 'pm' && $hours < 12) {
                $hours += 12;
            }

            if ($ampm === 'am' && $hours === 12) {
                $hours = 0;
            }

            if ($hours > 23 || $mins > 59) {
                return null;
            }

            return $this->fromMinutes($hours * 60 + $mins);
        }

        return null;
    }

    protected function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    protected function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    protected function stopKey(string $name): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($name)));
    }

    protected function looseKey(string $name): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($name));
    }

    protected function plateKey(string $plate): string
    {
        return str_replace(' ', '', strtoupper(trim($plate)));
    }

    protected function routeMap(): array
    {
        $map = [];

        foreach (DB::table('routes')->get(['RouteID', 'RouteName']) as $route) {
            $map[$this->stopKey($route->RouteName)] = $route;
            $map['~' . $this->looseKey($route->RouteName)] ??= $route;
        }

        return $map;
    }

    protected function busMap(): array
    {
        $map = [];

        foreach (Bus::get(['BusID', 'BusPlateNo', 'BusStatus']) as $bus) {
            $map[$this->plateKey($bus->BusPlateNo)] = $bus;
        }

        return $map;
    }

    protected function findStop(string $name, array $routeMap)
    {
        return $routeMap[$this->stopKey($name)]
            ?? $routeMap['~' . $this->looseKey($name)]
            ?? null;
    }

    protected function splitStops(string $text, array $routeMap): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        // Whole cell is one stop (even if its name contains a "-")
        if ($this->findStop($text, $routeMap)) {
            return [$text];
        }

        $parts = preg_split('/\s*(?:→|->|>|,|;|–|-)\s*/u', $text);

        return array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));
    }

    /**
     * Route = departure stops followed by arrival stops.
     */
    protected function resolveStops($departure, $arrival, array $routeMap): array
    {
        $parts = array_merge(
            $this->splitStops((string) $departure, $routeMap),
            $this->splitStops((string) $arrival, $routeMap)
        );

        $names = [];
        $ids = [];
        $unknown = [];

        foreach ($parts as $part) {
            $route = $this->findStop($part, $routeMap);

            if (! $route) {
                $unknown[] = $part;
                continue;
            }

            // Skip the same stop twice in a row
            if (end($ids) === $route->RouteID) {
                continue;
            }

            $ids[] = $route->RouteID;
            $names[] = $route->RouteName;
        }

        return [$names, $ids, array_values(array_unique($unknown))];
    }

    protected function scheduleKey(string $day, string $start, array $routeIds): string
    {
        return $day . '|' . $start . '|' . implode(',', $routeIds);
    }

    /**
     * Keys (day | start | ordered stop IDs) of schedules already in the system.
     */
    protected function existingKeys(): array
    {
        $rows = DB::table('bus_schedules')
            ->leftJoin('bus_routes', 'bus_routes.ScheduleID', '=', 'bus_schedules.ScheduleID')
            ->orderBy('bus_schedules.ScheduleID')
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->get([
                'bus_schedules.ScheduleID',
                'bus_schedules.Day',
                'bus_schedules.StartTime',
                'bus_routes.RouteID',
            ])
            ->groupBy('ScheduleID');

        $keys = [];

        foreach ($rows as $group) {
            $first = $group->first();
            $routeIds = $group->pluck('RouteID')->filter()->map(fn ($id) => (int) $id)->all();

            $keys[$this->scheduleKey($first->Day, substr((string) $first->StartTime, 0, 5), $routeIds)] = true;
        }

        return $keys;
    }
}