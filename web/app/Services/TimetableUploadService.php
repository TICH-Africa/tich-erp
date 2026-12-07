<?php

namespace App\Services;

use App\Models\AcademicProgram;
use App\Models\ProgramTimetable;
use App\Models\ProgramTimetableSession;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reads a timetable that Academics already produced (PDF, xlsx, xls or csv) and turns it into
 * real sessions, then stores them as a draft for the officer to check before publishing.
 *
 * The scheduler cannot do this job: a school's timetable is agreed with lecturers, rooms and
 * year groups, so what was issued is the authority and the app has to follow it.
 */
class TimetableUploadService
{
    private const DAY_ALIASES = [
        'sun' => 1, 'mon' => 2, 'tue' => 3, 'wed' => 4, 'thu' => 5, 'fri' => 6, 'sat' => 7,
    ];

    public function __construct(protected AuditService $audits) {}

    /**
     * @return array{sessions: list<array<string, mixed>>, problems: list<string>, sheets: int}
     */
    public function read(string $path, string $extension, AcademicProgram $program, Collection $units, Collection $lecturers): array
    {
        $grids = $extension === 'pdf' ? $this->pdfGrids($path) : [$this->sheetGrid($path, $extension)];

        if ($grids === [[]]) {
            return ['sessions' => [], 'problems' => ['No readable text was found in that file.'], 'sheets' => 0];
        }

        $sessions = [];
        $problems = [];

        foreach ($grids as $grid) {
            [$rows, $notes] = $this->sessionsFromGrid($grid, $program, $units, $lecturers);
            $sessions = array_merge($sessions, $rows);
            $problems = array_merge($problems, $notes);
        }

        return [
            'sessions' => $sessions,
            'problems' => array_values(array_unique($problems)),
            'sheets' => count($grids),
        ];
    }

    /**
     * Store what was read as a draft timetable. Any earlier draft for the same programme,
     * intake and teaching period is replaced, so uploading twice does not double the grid.
     *
     * @param  list<array<string, mixed>>  $sessions
     */
    public function storeDraft(
        AcademicProgram $program,
        int $teachingPeriod,
        string $title,
        array $sessions,
        array $source,
        Staff|Student|\App\Models\User|null $actor = null,
    ): ProgramTimetable {
        return DB::transaction(function () use ($program, $teachingPeriod, $title, $sessions, $source, $actor): ProgramTimetable {
            $replaced = ProgramTimetable::query()
                ->where('program_id', $program->id)
                ->where('teaching_period', $teachingPeriod)
                ->where('timetable_kind', 'lesson')
                ->where('status', 'draft')
                ->pluck('id')
                ->all();

            if ($replaced !== []) {
                ProgramTimetableSession::query()->whereIn('program_timetable_id', $replaced)->delete();
                ProgramTimetable::query()->whereIn('id', $replaced)->delete();
            }

            $timetable = ProgramTimetable::query()->create([
                'program_id' => $program->id,
                'curriculum_version_id' => $source['curriculum_version_id'] ?? null,
                'teaching_period' => $teachingPeriod,
                'title' => $title,
                'timetable_kind' => 'lesson',
                'campus_id' => $source['campus_id'] ?? null,
                'status' => 'draft',
                'source' => 'upload',
                'source_file' => $source['file'] ?? null,
                'source_name' => $source['name'] ?? null,
                'source_uploaded_at' => now(),
                'source_uploaded_by' => $actor?->id,
                'generation_notes' => $source['notes'] ?? null,
                'created_at' => now(),
            ]);

            foreach ($sessions as $session) {
                ProgramTimetableSession::query()->create([
                    'program_timetable_id' => $timetable->id,
                    'unit_id' => $session['unit_id'],
                    'staff_id' => $session['staff_id'],
                    'day_of_week' => $session['day_of_week'],
                    'start_time' => $session['start_time'],
                    'end_time' => $session['end_time'],
                    'session_date' => $session['session_date'] ?? null,
                    'week_no' => $session['week_no'] ?? null,
                    'source' => 'upload',
                    'external_ref' => Str::limit((string) $session['source_text'], 120, ''),
                    'session_type' => 'lesson',
                    'delivery_mode' => $session['delivery_mode'] ?? 'physical',
                    'title' => $session['title'],
                    'venue' => $session['venue'],
                    'class_group' => $session['class_group'],
                ]);
            }

            $this->audits->log(
                'academics.timetable.uploaded',
                'program_timetables',
                $timetable->id,
                null,
                [
                    'file' => $source['name'] ?? null,
                    'sessions' => count($sessions),
                    'teaching_period' => $teachingPeriod,
                    'replaced_drafts' => $replaced,
                ],
                'Timetable uploaded and read into a draft',
                'success',
                $actor?->id,
            );

            return $timetable;
        });
    }

    /**
     * @return list<list<list<string>>>
     */
    private function pdfGrids(string $path): array
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            return [[]];
        }

        try {
            $pdf = (new \Smalot\PdfParser\Parser)->parseFile($path);
        } catch (\Throwable) {
            return [[]];
        }

        $grids = [];

        foreach ($pdf->getPages() as $page) {
            $tokens = $this->pdfTokens($page);

            if ($tokens === []) {
                continue;
            }

            $grid = $this->gridFromTokens($tokens);

            if ($grid !== []) {
                $grids[] = $grid;
            }
        }

        return $grids === [] ? [[]] : $grids;
    }

    /**
     * Text with its position on the page. A timetable is a table, and the only way to rebuild
     * a table from a PDF is the coordinates: reading it as a stream of words loses which cell
     * each line belongs to.
     *
     * @return list<array{x: float, y: float, text: string}>
     */
    private function pdfTokens(\Smalot\PdfParser\Page $page): array
    {
        $tokens = [];

        try {
            $rows = $page->getDataTm();
        } catch (\Throwable) {
            return [];
        }

        foreach ($rows as $row) {
            $matrix = $row[0] ?? null;
            $text = trim((string) ($row[1] ?? ''));

            if (! is_array($matrix) || $text === '') {
                continue;
            }

            // getDataTm() returns the text matrix ["1","0","0","1",x,y] plus the string.
            $tokens[] = [
                'x' => (float) ($matrix[count($matrix) - 2] ?? 0),
                'y' => (float) ($matrix[count($matrix) - 1] ?? 0),
                'text' => $text,
            ];
        }

        return $tokens;
    }

    /**
     * @param  list<array{x: float, y: float, text: string}>  $tokens
     * @return list<list<string>>
     */
    private function gridFromTokens(array $tokens): array
    {
        // PDF y grows upwards, so band rows from the top down and keep x order left to right.
        usort($tokens, fn ($a, $b) => $b['y'] <=> $a['y'] ?: $a['x'] <=> $b['x']);

        $lines = [];
        $current = null;

        foreach ($tokens as $token) {
            if ($current === null || abs($token['y'] - $current['y']) > 3.0) {
                $current = ['y' => $token['y'], 'cells' => []];
                $lines[] = &$current;

                continue;
            }

            $last = count($lines) - 1;
            $lines[$last]['cells'][] = $token;
        }

        $rendered = [];

        foreach ($lines as $line) {
            $cells = [];

            foreach ($line['cells'] as $token) {
                $placed = false;

                foreach ($cells as $index => $cell) {
                    if (abs($cell['x'] - $token['x']) <= 12) {
                        $cells[$index]['text'] .= ' '.$token['text'];
                        $placed = true;

                        break;
                    }
                }

                if (! $placed) {
                    $cells[] = ['x' => $token['x'], 'text' => $token['text']];
                }
            }

            usort($cells, fn ($a, $b) => $a['x'] <=> $b['x']);
            $rendered[] = array_map(fn ($cell) => trim(preg_replace('/\s+/', ' ', $cell['text'])), $cells);
        }

        return $rendered;
    }

    /**
     * @return list<list<string>>
     */
    private function sheetGrid(string $path, string $extension): array
    {
        $rows = (new \App\Support\SpreadsheetTabularReader)->rows($path, $extension);

        return array_map(
            fn (array $row) => array_map(fn ($cell) => trim((string) ($cell ?? '')), $row),
            $rows
        );
    }

    /**
     * @param  list<list<string>>  $grid
     * @return array{0: list<array<string, mixed>>, 1: list<string>}
     */
    private function sessionsFromGrid(array $grid, AcademicProgram $program, Collection $units, Collection $lecturers): array
    {
        $sessions = [];
        $problems = [];

        $dayColumns = $this->dayColumns($grid);
        $timeColumn = $this->timeColumn($grid);

        if ($dayColumns !== [] && $timeColumn !== null) {
            foreach ($grid as $row) {
                $slot = $this->timePair((string) ($row[$timeColumn] ?? ''));

                if (! $slot) {
                    continue;
                }

                foreach ($dayColumns as $dayNumber => $columnIndex) {
                    $cell = trim((string) ($row[$columnIndex] ?? ''));

                    if ($cell === '' || $this->isHeader($cell)) {
                        continue;
                    }

                    $session = $this->session($cell, $dayNumber, $slot[0], $slot[1], $program, $units, $lecturers);

                    if ($session) {
                        $sessions[] = $session;
                    }
                }
            }

            return [$sessions, $problems];
        }

        // Long format (one session per row), or free text where each line carries its own day and time.
        foreach ($grid as $row) {
            $cells = array_values(array_filter(array_map(fn ($cell) => trim((string) $cell), $row), fn ($cell) => $cell !== ''));

            if ($cells === []) {
                continue;
            }

            $joined = implode(' | ', $cells);
            $day = $this->dayNumber($joined);
            $slot = $this->timePair($joined);

            if (! $day || ! $slot) {
                continue;
            }

            $session = $this->session($joined, $day, $slot[0], $slot[1], $program, $units, $lecturers);

            if ($session) {
                $sessions[] = $session;
            }
        }

        if ($sessions === []) {
            $problems[] = 'Could not find a day and a time to hang the sessions on. A grid of days across the top with times down the side, or one row per session, both read fine.';
        }

        return [$sessions, $problems];
    }

    /**
     * @param  list<list<string>>  $grid
     * @return array<int, int>
     */
    private function dayColumns(array $grid): array
    {
        $columns = [];

        foreach ($grid as $row) {
            foreach ($row as $index => $cell) {
                $day = $this->dayNumber((string) $cell);

                if ($day && ! isset($columns[$day])) {
                    $columns[$day] = $index;
                }
            }
        }

        return count($columns) >= 2 ? $columns : [];
    }

    /**
     * @param  list<list<string>>  $grid
     */
    private function timeColumn(array $grid): ?int
    {
        $counts = [];

        foreach ($grid as $row) {
            foreach ($row as $index => $cell) {
                if ($this->timePair((string) $cell)) {
                    $counts[$index] = ($counts[$index] ?? 0) + 1;
                }
            }
        }

        arsort($counts);

        return ($counts === [] || reset($counts) < 2) ? null : (int) array_key_first($counts);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function timePair(string $text): ?array
    {
        $pattern = '/(\d{1,2})[:.](\d{2})?\s*(?:a\.?m\.?|p\.?m\.?)?\s*(?:-|–|to|until|till)\s*(\d{1,2})[:.](\d{2})?\s*(a\.?m\.?|p\.?m\.?)/i';

        if (preg_match($pattern, $text, $m)) {
            return [$this->clock((int) $m[1], $m[2] ?? '', $m[5] ?? ($m[4] ?? '') ?: 'am'), $this->clock((int) $m[3], $m[4] ?? '', $m[5] ?? '')];
        }

        if (preg_match('/(\d{1,2})[:.](\d{2})\s*(?:-|–|to)\s*(\d{1,2})[:.](\d{2})/', $text, $m)) {
            return [$this->clock((int) $m[1], $m[2]), $this->clock((int) $m[3], $m[4])];
        }

        if (preg_match('/\b(\d{1,2})00\s*(?:hrs|h)?\s*(?:-|–|to)\s*(\d{1,2})00\b/i', $text, $m)) {
            return [$this->clock((int) $m[1], '00'), $this->clock((int) $m[2], '00')];
        }

        return null;
    }

    private function clock(int $hour, string $minutes, string $meridiem = ''): string
    {
        $minutes = preg_match('/^\d{2}$/', $minutes) ? (int) $minutes : 0;
        $meridiem = strtolower(trim($meridiem));

        if (str_starts_with($meridiem, 'p') && $hour < 12) {
            $hour += 12;
        }

        if (str_starts_with($meridiem, 'a') && $hour === 12) {
            $hour = 0;
        }

        if ($hour > 23) {
            $hour = 23;
        }

        return sprintf('%02d:%02d:00', $hour, min(59, $minutes));
    }

    private function dayNumber(string $text): ?int
    {
        $needle = strtolower(preg_replace('/[^a-z0-9]/', '', $text) ?? '');

        foreach (self::DAY_ALIASES as $alias => $number) {
            if (preg_match('/\b'.preg_quote($alias, '/').'[a-z]*\b/', $needle, $m)) {
                // "THUR" and "THU" both mean Thursday; a bare day name only counts as a column header.
                return $number;
            }
        }

        return null;
    }

    private function isHeader(string $cell): bool
    {
        return $this->dayNumber($cell) !== null && $this->timePair($cell) === null && strlen($cell) <= 12;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function session(string $cell, int $dayNumber, string $start, string $end, AcademicProgram $program, Collection $units, Collection $lecturers): ?array
    {
        $lines = collect(preg_split('/\r\n|\r|\n| \| /', $cell) ?: [])
            ->map(fn ($line) => trim(preg_replace('/\s+/', ' ', $line) ?? ''))
            ->filter()
            ->values();

        if ($lines->isEmpty()) {
            return null;
        }

        $unit = $this->matchUnit($cell, $units);
        $lecturer = $this->matchLecturer($cell, $lecturers);
        $venue = $lines->first(fn ($line) => preg_match('/\b(room|lab|laboratory|hall|auditorium|block|lecture|clinic|site|workshop)\b/i', $line) && $line !== $unit?->unit_code);

        return [
            'day_of_week' => $dayNumber,
            'start_time' => $start,
            'end_time' => $end > $start ? $end : $start,
            'unit_id' => $unit?->id,
            'staff_id' => $lecturer?->id,
            'title' => $unit ? $unit->unit_code.' '.Str::limit($unit->unit_name, 60, '') : Str::limit($cell, 120, ''),
            'venue' => $venue ? Str::limit($venue, 190, '') : null,
            'class_group' => $this->classGroup($cell, $program),
            'delivery_mode' => preg_match('/\bonline\b/i', $cell) ? 'online' : 'physical',
            'session_date' => null,
            'week_no' => $this->weekNumber($cell),
            'source_text' => $cell,
        ];
    }

    private function matchUnit(string $cell, Collection $units): ?Unit
    {
        $haystack = strtoupper(preg_replace('/\s+/', '', $cell) ?? '');

        $byCode = $units->first(fn (Unit $unit) => $unit->unit_code !== '' && str_contains($haystack, strtoupper(preg_replace('/\s+/', '', $unit->unit_code) ?? '')));

        if ($byCode) {
            return $byCode;
        }

        return $units->first(fn (Unit $unit) => str_contains(strtolower($cell), strtolower($unit->unit_name)));
    }

    private function matchLecturer(string $cell, Collection $lecturers): ?Staff
    {
        $haystack = strtolower(preg_replace('/[^a-z ]/', ' ', $cell) ?? '');

        foreach ($lecturers as $lecturer) {
            $names = collect([$lecturer->first_name, $lecturer->middle_name, $lecturer->surname])
                ->filter()
                ->map(fn ($name) => strtolower(trim((string) $name)));

            if ($names->isEmpty()) {
                continue;
            }

            $surname = $names->last();

            if ($surname && str_contains($haystack, $surname) && str_contains($haystack, $names->first())) {
                return $lecturer;
            }
        }

        return $lecturers->first(fn (Staff $lecturer) => $lecturer->employee_number && stripos($cell, (string) $lecturer->employee_number) !== false);
    }

    private function classGroup(string $cell, AcademicProgram $program): ?string
    {
        if (preg_match('/\b(?:year|yr)\s*([1-9])\b/i', $cell, $m)) {
            return 'Year '.$m[1];
        }

        if (preg_match('/\b([A-Z]{1,3}\d[A-Z0-9]{0,4})\b/', $cell, $m)) {
            return $m[1];
        }

        return null;
    }

    private function weekNumber(string $cell): ?int
    {
        return preg_match('/\bweek\s*(\d{1,2})\b/i', $cell, $m) ? (int) $m[1] : null;
    }
}
