<?php

namespace App\Services;

use App\Models\Semester;
use App\Models\Student;
use App\Services\Finance\StudentFeeBalanceService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentExamCardService
{
    public function __construct(
        protected PrintDocumentService $printDocuments,
        protected StudentFeeBalanceService $feeBalances,
    ) {}

    /**
     * @return array{
     *     semester_id: ?int,
     *     semester_label: ?string,
     *     upcoming_exams: Collection<int, object>,
     *     exam_card: ?object,
     *     fee_cleared: bool,
     *     can_view_exam_card: bool
     * }
     */
    public function portalData(Student $student): array
    {
        $student->loadMissing(['applicant', 'program', 'campus']);

        // Find the best semester: one with fee clearance, or latest registration
        $semester = $this->resolveSemester($student);
        $semesterId = $semester?->id;

        // Also check if student has ANY fee-cleared registration (for canView fallback)
        $hasAnyClearedRegistration = DB::table('student_semester_registrations')
            ->where('student_id', $student->id)
            ->where('is_fee_cleared', true)
            ->exists();

        $overallFeeCleared = $hasAnyClearedRegistration
            || strtolower((string) $student->fee_clearance_status) === 'cleared'
            || (bool) ($this->feeBalances->position($student)['is_cleared'] ?? false);

        $upcomingExams = $semesterId
            ? $this->upcomingExams($student, (int) $semesterId)
            : collect();

        $examCard = $semesterId
            ? $this->findExamCard($student->id, (int) $semesterId)
            : null;

        // Can view if: specific semester is cleared OR student is cleared overall
        $canView = $semesterId
            && ($this->financeClearedForSemester($student, (int) $semesterId) || $overallFeeCleared);

        if ($canView && ! $examCard) {
            $examCard = $this->issueExamCardIfEligible($student, (int) $semesterId);
        }

        return [
            'semester_id' => $semesterId,
            'semester_label' => $semester?->semester_label,
            'upcoming_exams' => $upcomingExams,
            'exam_card' => $examCard,
            'fee_cleared' => (bool) $canView,
            'can_view_exam_card' => (bool) $canView,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDocument(Student $student, int $semesterId): array
    {
        $student->loadMissing(['applicant', 'program.department', 'campus']);

        $semester = Semester::query()->with('academicYear')->findOrFail($semesterId);
        abort_unless($this->financeClearedForSemester($student, $semesterId), 404, 'Finance must clear your fees before an exam card is available.');

        $examCard = $this->findExamCard($student->id, $semesterId)
            ?? $this->issueExamCardIfEligible($student, $semesterId);

        abort_unless($examCard, 404, 'Exam card is not available.');

        $units = $this->examCardUnits($student, $semesterId);

        return [
            'student' => $student,
            'semester' => $semester,
            'exam_card' => $examCard,
            'units' => $units,
            'program' => $student->program,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function printViewData(array $document, bool $includeActions = true, ?int $semesterId = null): array
    {
        $student = $document['student'];
        $semester = $document['semester'];
        $examCard = $document['exam_card'];
        $semesterId ??= (int) $semester->id;

        $verificationUrl = URL::temporarySignedRoute(
            'public.exam-cards.verify',
            now()->addYear(),
            ['examCard' => $examCard->id],
        );

        if (($examCard->qr_code_data ?? null) !== $verificationUrl) {
            DB::table('exam_cards')->where('id', $examCard->id)->update(['qr_code_data' => $verificationUrl]);
        }

        return array_merge($document, [
            'documentTitle' => 'Examination card',
            'documentSubtitle' => $semester->semester_label,
            'documentRef' => $this->printDocuments->documentRef('EC', $examCard->exam_card_number),
            'paperOrientation' => 'landscape',
            'paperFormat' => [85.60, 53.98],
            'idCardLayout' => true,
            'logoProfile' => 'exam_card',
            'bodyClass' => 'tich-exam-card-page',
            'verificationUrl' => $verificationUrl,
            'profilePhoto' => $this->profilePhotoDataUri($student),
            'backUrl' => $includeActions
                ? route('portal.dashboard', ['section' => 'academics', 'tab' => 'exams'])
                : null,
            'pdfUrl' => $includeActions
                ? route('portal.exam-card.pdf', ['semester' => $semesterId])
                : null,
        ]);
    }

    public function cachedPdfBinary(Student $student, int $semesterId): string
    {
        $document = $this->buildDocument($student, $semesterId);
        $examCard = $document['exam_card'];
        $scheduleStamp = $this->examScheduleCacheStamp($student->id, $semesterId);
        $issuedStamp = $this->timestampFromDbValue($examCard->issued_at ?? null);

        $cacheKey = sprintf(
            'student.exam_card.pdf.v7.%d.%d.%d.%s.%s',
            $student->id,
            $semesterId,
            (int) ($examCard->id ?? 0),
            $issuedStamp,
            $scheduleStamp,
        );

        // Never cache PDF bytes in DB/Redis cache — binary is corrupted in UTF-8 cache columns on production.
        return $this->readOrBuildExamCardPdfFile($cacheKey, function () use ($document) {
            $data = $this->printViewData($document, includeActions: false);

            return $this->printDocuments->pdfBinary(
                'portal.exam-card.print',
                $data,
                'landscape',
            );
        });
    }

    private function readOrBuildExamCardPdfFile(string $cacheKey, callable $builder): string
    {
        $path = $this->examCardPdfPath($cacheKey);
        if (is_file($path)) {
            $bytes = file_get_contents($path);
            if (is_string($bytes) && str_starts_with($bytes, '%PDF')) {
                return $bytes;
            }
        }

        $binary = $builder();
        if (! is_string($binary) || ! str_starts_with($binary, '%PDF')) {
            throw new \RuntimeException('Exam card PDF could not be generated. Check storage permissions and server logs.');
        }

        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, $binary);

        return $binary;
    }

    private function examCardPdfPath(string $cacheKey): string
    {
        return storage_path('app/exam-card-pdf/'.hash('sha256', $cacheKey).'.pdf');
    }

    private function profilePhotoDataUri(Student $student): ?string
    {
        $path = trim(str_replace('\\', '/', (string) $student->photo_path));
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $student->photoUrl();
        }

        $path = preg_replace('#^(public/|storage/)#', '', ltrim($path, '/')) ?? $path;
        $absolutePath = Storage::disk('public')->path($path);
        if (! is_file($absolutePath)) {
            return $student->photoUrl();
        }

        $mime = mime_content_type($absolutePath) ?: '';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
            return $student->photoUrl();
        }

        $contents = file_get_contents($absolutePath);
        return is_string($contents) ? 'data:'.$mime.';base64,'.base64_encode($contents) : $student->photoUrl();
    }

    public function inlinePdfResponse(Student $student, int $semesterId, string $filename): Response
    {
        $binary = $this->cachedPdfBinary($student, $semesterId);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function downloadPdfResponse(Student $student, int $semesterId, string $filename): StreamedResponse
    {
        $binary = $this->cachedPdfBinary($student, $semesterId);

        return response()->streamDownload(function () use ($binary) {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function timestampFromDbValue(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        $parsed = strtotime((string) $value);

        return $parsed ?: 0;
    }

    private function examScheduleCacheStamp(int $studentId, int $semesterId): string
    {
        $unitIds = $this->registeredUnitIds($studentId, $semesterId);
        if ($unitIds === []) {
            return '0';
        }

        $row = DB::table('exam_schedules')
            ->where('semester_id', $semesterId)
            ->whereIn('unit_id', $unitIds)
            ->selectRaw('COUNT(*) as c, MAX(id) as max_id')
            ->first();

        if (! $row || (int) $row->c === 0) {
            return '0';
        }

        return (int) $row->c.'-'.(int) $row->max_id;
    }

    /**
     * @return Collection<int, object>
     */
    public function upcomingExams(Student $student, int $semesterId): Collection
    {
        $unitIds = $this->registeredUnitIds($student->id, $semesterId);

        if ($unitIds === []) {
            return collect();
        }

        $today = now()->toDateString();

        $eligibility = DB::table('exam_eligibility_matrix')
            ->where('student_id', $student->id)
            ->where('semester_id', $semesterId)
            ->whereIn('unit_id', $unitIds)
            ->get()
            ->keyBy('unit_id');
        $financeCleared = $this->financeClearedForSemester($student, $semesterId);

        return DB::table('exam_schedules as es')
            ->join('units as u', 'u.id', '=', 'es.unit_id')
            ->where('es.semester_id', $semesterId)
            ->whereIn('es.unit_id', $unitIds)
            ->where('es.exam_date', '>=', $today)
            ->whereIn('es.status', ['scheduled', 'in_progress'])
            ->orderBy('es.exam_date')
            ->orderBy('es.start_time')
            ->select([
                'es.id',
                'es.unit_id',
                'es.semester_id',
                'es.exam_date',
                'es.start_time',
                'es.end_time',
                'es.venue',
                'es.exam_type',
                'es.status',
                'u.unit_code',
                'u.unit_name',
            ])
            ->get()
            ->map(function ($row) use ($eligibility, $financeCleared) {
                $elig = $eligibility->get($row->unit_id);

                return (object) [
                    'schedule_id' => (int) $row->id,
                    'unit_id' => (int) $row->unit_id,
                    'unit_code' => $row->unit_code,
                    'unit_name' => $row->unit_name,
                    'exam_date' => $row->exam_date,
                    'start_time' => $row->start_time,
                    'end_time' => $row->end_time,
                    'venue' => $row->venue,
                    'exam_type' => $row->exam_type,
                    'status' => $row->status,
                    'eligible_for_exams' => $financeCleared || ($elig && (bool) $elig->eligible_for_exams),
                    'fee_clearance_check_passed' => $financeCleared || ($elig && (bool) $elig->fee_clearance_check_passed),
                    'attendance_percentage' => $elig?->attendance_percentage,
                ];
            });
    }

    /**
     * @return list<object>
     */
    public function examCardUnits(Student $student, int $semesterId): array
    {
        $unitIds = $this->registeredUnitIds($student->id, $semesterId);

        if ($unitIds === []) {
            return [];
        }

        return DB::table('units as u')
            ->leftJoin('exam_eligibility_matrix as eem', function ($join) use ($student, $semesterId) {
                $join->on('eem.unit_id', '=', 'u.id')
                    ->where('eem.student_id', '=', $student->id)
                    ->where('eem.semester_id', '=', $semesterId);
            })
            ->leftJoin('exam_schedules as es', function ($join) use ($semesterId) {
                $join->on('es.unit_id', '=', 'u.id')
                    ->where('es.semester_id', '=', $semesterId);
            })
            ->whereIn('u.id', $unitIds)
            ->when(! $this->financeClearedForSemester($student, $semesterId), function ($query) {
                $query->whereNull('eem.eligible_for_exams')
                    ->orWhere('eem.eligible_for_exams', 1);
            })
            ->orderBy('u.unit_code')
            ->get([
                'u.unit_code',
                'u.unit_name',
                'es.exam_date',
                'es.start_time',
                'es.end_time',
                'es.venue',
                'es.exam_type',
            ])
            ->map(fn ($row) => (object) [
                'unit_code' => $row->unit_code,
                'unit_name' => $row->unit_name,
                'exam_date' => $row->exam_date,
                'start_time' => $row->start_time,
                'end_time' => $row->end_time,
                'venue' => $row->venue,
                'exam_type' => $row->exam_type,
            ])
            ->values()
            ->all();
    }

    private function resolveSemester(Student $student): ?Semester
    {
        // First, try to find a semester where the student has fee clearance
        $clearedSemesterId = DB::table('student_semester_registrations')
            ->where('student_id', $student->id)
            ->where('is_fee_cleared', true)
            ->orderByDesc('registration_date')
            ->orderByDesc('id')
            ->value('semester_id');

        if ($clearedSemesterId) {
            $clearedSemester = Semester::query()->with('academicYear')->find($clearedSemesterId);
            if ($clearedSemester) {
                return $clearedSemester;
            }
        }

        // Fallback to latest registration
        $registeredSemesterId = DB::table('student_semester_registrations')
            ->where('student_id', $student->id)
            ->orderByDesc('registration_date')
            ->orderByDesc('id')
            ->value('semester_id');

        if ($registeredSemesterId) {
            $registeredSemester = Semester::query()->with('academicYear')->find($registeredSemesterId);
            if ($registeredSemester) {
                return $registeredSemester;
            }
        }

        if ($student->current_semester_id) {
            $currentSemester = Semester::query()->with('academicYear')->find($student->current_semester_id);
            if ($currentSemester) {
                return $currentSemester;
            }
        }

        $current = Semester::query()->with('academicYear')->where('is_current', 1)->first();
        if ($current) {
            return $current;
        }

        return Semester::query()
            ->with('academicYear')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first()
            ?? Semester::query()->with('academicYear')->orderByDesc('start_date')->orderByDesc('id')->first();
    }

    /**
     * @return list<int>
     */
    private function registeredUnitIds(int $studentId, int $semesterId): array
    {
        return DB::table('registered_units as ru')
            ->join('student_semester_registrations as ssr', 'ssr.id', '=', 'ru.semester_registration_id')
            ->where('ssr.student_id', $studentId)
            ->where('ssr.semester_id', $semesterId)
            ->pluck('ru.unit_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function studentRegisteredForSemester(Student $student, int $semesterId): bool
    {
        return (int) $student->current_semester_id === $semesterId
            || DB::table('student_semester_registrations')
                ->where('student_id', $student->id)
                ->where('semester_id', $semesterId)
                ->exists();
    }

    private function financeClearedForSemester(Student $student, int $semesterId): bool
    {
        $registration = DB::table('student_semester_registrations')
            ->where('student_id', $student->id)
            ->where('semester_id', $semesterId)
            ->first(['is_fee_cleared']);

        // If the specific semester registration is fee cleared, allow exam card
        if ((bool) ($registration?->is_fee_cleared)) {
            return true;
        }

        // If student's overall fee clearance status is cleared, allow
        if (strtolower((string) $student->fee_clearance_status) === 'cleared') {
            return true;
        }

        // Check overall position - only block if NOT cleared overall
        $position = $this->feeBalances->position($student);
        return (bool) ($position['is_cleared'] ?? false);
    }

    private function findExamCard(int $studentId, int $semesterId): ?object
    {
        return DB::table('exam_cards')
            ->where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->where('is_voided', 0)
            ->orderByDesc('issued_at')
            ->first();
    }

    private function issueExamCardIfEligible(Student $student, int $semesterId): ?object
    {
        if (! $this->financeClearedForSemester($student, $semesterId)) {
            return null;
        }

        $existing = DB::table('exam_cards')
            ->where('student_id', $student->id)
            ->where('semester_id', $semesterId)
            ->first();

        if ($existing && ! $existing->is_voided) {
            return $existing;
        }

        $cardNumber = 'EC-'.now()->format('Y').'-'.strtoupper(Str::random(10));

        try {
            $id = DB::table('exam_cards')->insertGetId([
                'exam_card_number' => $cardNumber,
                'student_id' => $student->id,
                'semester_id' => $semesterId,
                'examination_number' => $student->registration_number,
                'qr_code_data' => $cardNumber,
                'issued_at' => now(),
                'is_voided' => 0,
            ]);
        } catch (QueryException) {
            return $this->findExamCard($student->id, $semesterId);
        }

        return DB::table('exam_cards')->where('id', $id)->first();
    }

}
