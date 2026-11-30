<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Lead;
use App\Models\Marketing\LeadActivity;
use App\Models\Marketing\Report;
use App\Models\Applicant;
use App\Models\Student;
use App\Models\AcademicProgram;
use App\Services\PrintDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        protected PrintDocumentService $documents,
    ) {}

    public function index(): View
    {
        // Leads overview
        $totalLeads = Lead::count();
        $leadsByStage = Lead::select('stage')
            ->selectRaw('count(*) as count')
            ->groupBy('stage')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->stage => $row->count]);
        $leadsBySource = Lead::select('source')
            ->selectRaw('count(*) as count')
            ->groupBy('source')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->source => $row->count]);
        $recentLeads = Lead::with('program')->latest()->take(5)->get();

        // Lead Activities overview
        $totalActivities = LeadActivity::count();
        $activitiesByType = LeadActivity::select('activity_type')
            ->selectRaw('count(*) as count')
            ->groupBy('activity_type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->activity_type => $row->count]);
        $pendingActivities = LeadActivity::where('completed', false)->count();
        $completedActivities = LeadActivity::where('completed', true)->count();
        $overdueActivities = LeadActivity::where('completed', false)
            ->where('scheduled_date', '<', now()->toDateString())
            ->count();

        // Reports overview
        $totalReports = Report::count();
        $reportsByStatus = Report::select('status')
            ->selectRaw('count(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->status => $row->count]);
        $reportsByType = Report::select('report_type')
            ->selectRaw('count(*) as count')
            ->groupBy('report_type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->report_type => $row->count]);
        $recentReports = Report::with('preparedBy')->latest()->take(5)->get();

        // Enrolled Students overview
        $totalStudents = Student::where('is_active', true)->count();
        $studentsByProgram = Student::where('is_active', true)
            ->select('program_id')
            ->selectRaw('count(*) as count')
            ->groupBy('program_id')
            ->with('program:id,program_name')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->program?->program_name ?? 'Unknown' => $row->count]);
        $studentsByStatus = Student::where('is_active', true)
            ->select('enrollment_status')
            ->selectRaw('count(*) as count')
            ->groupBy('enrollment_status')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->enrollment_status => $row->count]);
        $recentIntakes = Student::where('is_active', true)
            ->select('cohort_intake')
            ->selectRaw('count(*) as count')
            ->groupBy('cohort_intake')
            ->orderByDesc('count')
            ->take(5)
            ->get()
            ->mapWithKeys(fn ($row) => [$row->cohort_intake => $row->count]);

        // Content overview (from marketing content tables)
        $aboutCount = \App\Models\Portal\AboutContentBlock::count();
        $blogCount = \App\Models\Portal\BlogPost::count();
        $pageCount = \App\Models\Portal\CmsPage::count();
        $eventCount = \App\Models\Portal\Event::count();
        $heroSlideCount = \App\Models\Portal\CarouselSlide::count();

        return view('marketing.analytics.index', array_merge([
            'totalLeads' => $totalLeads,
            'leadsByStage' => $leadsByStage,
            'leadsBySource' => $leadsBySource,
            'recentLeads' => $recentLeads,
            'totalActivities' => $totalActivities,
            'activitiesByType' => $activitiesByType,
            'pendingActivities' => $pendingActivities,
            'completedActivities' => $completedActivities,
            'overdueActivities' => $overdueActivities,
            'totalReports' => $totalReports,
            'reportsByStatus' => $reportsByStatus,
            'reportsByType' => $reportsByType,
            'recentReports' => $recentReports,
            'totalStudents' => $totalStudents,
            'studentsByProgram' => $studentsByProgram,
            'studentsByStatus' => $studentsByStatus,
            'recentIntakes' => $recentIntakes,
            'aboutCount' => $aboutCount,
            'blogCount' => $blogCount,
            'pageCount' => $pageCount,
            'eventCount' => $eventCount,
            'heroSlideCount' => $heroSlideCount,
        ], $this->studentAnalyticsData()));
    }

    public function downloadStudentAnalytics(): StreamedResponse
    {
        return $this->documents->downloadPdf(
            'marketing.analytics.student-report',
            $this->studentAnalyticsData(),
            'student-admissions-analytics-'.now()->format('Y-m-d').'.pdf',
            'landscape',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function studentAnalyticsData(): array
    {
        $hasApplicants = Schema::hasTable('applicants');
        $hasStudents = Schema::hasTable('students');

        $totalApplications = $hasApplicants ? Applicant::query()->count() : 0;
        $submittedApplications = $hasApplicants
            ? Applicant::query()->whereNotNull('status')->where('status', '!=', 'draft')->count()
            : 0;
        $underReview = $hasApplicants
            ? Applicant::query()
                ->whereIn('status', ['submitted_admin', 'submitted', 'academic_review'])
                ->where(function (Builder $query): void {
                    $query->whereNull('academic_review_status')
                        ->orWhereNotIn('academic_review_status', ['approved', 'rejected']);
                })
                ->count()
            : 0;
        $activeStudents = $hasStudents ? Student::query()->where('is_active', 1)->count() : 0;

        $programs = Schema::hasTable('academic_programs')
            ? AcademicProgram::query()->orderBy('program_name')->get(['id', 'program_code', 'program_name'])
            : collect();
        $applicationCounts = $hasApplicants
            ? DB::table('applicants')
                ->select('program_id', DB::raw('COUNT(*) as total'))
                ->whereNotNull('status')
                ->where('status', '!=', 'draft')
                ->groupBy('program_id')
                ->pluck('total', 'program_id')
            : collect();
        $studentCounts = $hasStudents
            ? DB::table('students')
                ->select('program_id', DB::raw('COUNT(*) as total'))
                ->where('is_active', 1)
                ->groupBy('program_id')
                ->pluck('total', 'program_id')
            : collect();

        $programBreakdown = $programs->map(fn (AcademicProgram $program): array => [
            'name' => trim(($program->program_code ? $program->program_code.' - ' : '').$program->program_name),
            'applications' => (int) ($applicationCounts[$program->id] ?? 0),
            'enrolled' => (int) ($studentCounts[$program->id] ?? 0),
        ]);

        $unassignedApplications = (int) ($applicationCounts[null] ?? 0);
        $unassignedStudents = (int) ($studentCounts[null] ?? 0);
        if ($unassignedApplications > 0 || $unassignedStudents > 0) {
            $programBreakdown->push([
                'name' => 'Programme not assigned',
                'applications' => $unassignedApplications,
                'enrolled' => $unassignedStudents,
            ]);
        }

        $trend = collect(range(11, 0))->map(function (int $monthsAgo) use ($hasApplicants, $hasStudents): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $nextMonth = $month->copy()->addMonth();

            $applications = $hasApplicants
                ? Applicant::query()
                    ->whereNotNull('status')
                    ->where('status', '!=', 'draft')
                    ->where('created_at', '>=', $month)
                    ->where('created_at', '<', $nextMonth)
                    ->count()
                : 0;
            $enrollments = $hasStudents
                ? Student::query()
                    ->where('is_active', 1)
                    ->where('date_of_admission', '>=', $month->toDateString())
                    ->where('date_of_admission', '<', $nextMonth->toDateString())
                    ->count()
                : 0;

            return [
                'month' => $month->format('M Y'),
                'applications' => $applications,
                'enrollments' => $enrollments,
            ];
        });

        return [
            'totalApplications' => $totalApplications,
            'submittedApplications' => $submittedApplications,
            'underReview' => $underReview,
            'activeStudents' => $activeStudents,
            'programBreakdown' => $programBreakdown,
            'trend' => $trend,
            'maxProgramCount' => max(1, (int) $programBreakdown->max(fn (array $row): int => max($row['applications'], $row['enrolled'])) ?: 0),
            'maxTrendCount' => max(1, (int) $trend->max(fn (array $row): int => max($row['applications'], $row['enrollments'])) ?: 0),
        ];
    }
}