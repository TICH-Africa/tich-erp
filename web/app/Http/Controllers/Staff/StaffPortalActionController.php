<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\LessonPlan;
use App\Models\ObjectiveAssessment;
use App\Models\Staff;
use App\Models\UnitAllocation;
use App\Models\UnitContent;
use App\Services\AttendanceSessionGenerationService;
use App\Services\ContinuousAssessmentService;
use App\Services\LessonPlanContextService;
use App\Services\LessonPlanDocumentService;
use App\Services\ObjectiveAutoGradingService;
use App\Services\ObjectivePaperDocumentService;
use App\Services\StaffExamMarksService;
use App\Services\StaffPortalDashboardService;
use App\Services\StaffPortalService;
use App\Services\StaffTeachingService;
use App\Services\StoredFileService;
use App\Services\StudentUnitContentAccessService;
use App\Services\UnitLearningContentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffPortalActionController extends Controller
{
    public function __construct(
        protected StaffPortalService $portalService,
        protected StaffTeachingService $teaching,
        protected AttendanceSessionGenerationService $attendanceGeneration,
        protected StaffExamMarksService $examMarks,
        protected ContinuousAssessmentService $assessments,
        protected LessonPlanDocumentService $lessonPlanDocuments,
        protected LessonPlanContextService $lessonPlanContext,
        protected ObjectiveAutoGradingService $objectiveGrading,
        protected ObjectivePaperDocumentService $objectivePapers,
        protected StoredFileService $files,
        protected UnitLearningContentNotificationService $contentNotifications,
    ) {}

    public function lessonPlanContext(Request $request): JsonResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);

        $allocation = UnitAllocation::query()
            ->where('staff_id', $staff->id)
            ->findOrFail($request->integer('allocation_id'));

        $defaults = $this->lessonPlanContext->defaultsForAllocation(
            $staff,
            $allocation,
            $request->string('planned_date')->toString() ?: null,
        );

        return response()->json(['defaults' => $defaults]);
    }

    public function storeLessonPlan(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));
        $sourceType = $request->input('source_type') === 'upload' ? 'upload' : 'form';

        $validated = $request->validate(array_merge(
            $this->lessonPlanFieldRules($sourceType, false),
            $sourceType === 'upload'
                ? ['document' => ['required', 'file', 'max:'.config('tich-lesson-plans.upload.max_kb', 10240), 'mimes:pdf,doc,docx']]
                : [],
        ));

        $planData = $this->lessonPlanDocuments->mapValidatedPlanData($validated, $sourceType);

        if ($sourceType === 'form') {
            abort_if(
                ($planData['form_payload']['session_rows'] ?? []) === [],
                422,
                'Add at least one row to the lesson session plan table.'
            );
        }

        if ($sourceType === 'upload') {
            $upload = $this->lessonPlanDocuments->storeUpload($staff, $request->file('document'));
            $planData = array_merge($planData, $upload);
        }

        $plan = $this->teaching->createLessonPlan($staff, $allocation, $planData);

        if ($request->boolean('submit')) {
            try {
                $this->teaching->submitLessonPlan($plan, $staff);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                return redirect()->route('staff.dashboard', ['section' => 'lesson-plans', 'edit_plan' => $plan->id])
                    ->withErrors(['lesson_plan' => $exception->getMessage()]);
            }
        }

        return redirect()->route('staff.dashboard', ['section' => 'lesson-plans', 'edit_plan' => $plan->id])
            ->with('status', $request->boolean('submit')
                ? 'Lesson plan submitted to HOD, Academic Registrar, and QA Officer.'
                : 'Lesson plan saved as draft.');
    }

    public function submitLessonPlan(Request $request, LessonPlan $plan): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        try {
            $this->teaching->submitLessonPlan($plan, $staff);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            return back()->withErrors(['lesson_plan' => $exception->getMessage()]);
        }

        return back()->with('status', 'Lesson plan submitted to HOD, Academic Registrar, and QA Officer.');
    }

    public function verifyLessonPlan(Request $request, LessonPlan $plan): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $this->teaching->verifyLessonPlan($plan, $staff);

        return back()->with('status', 'Lesson plan verified. You can now submit it for approval.');
    }

    public function updateLessonPlan(Request $request, LessonPlan $plan): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless((int) $plan->prepared_by === (int) $staff->id, 403);

        $sourceType = $plan->source_type === 'upload' ? 'upload' : 'form';

        $validated = $request->validate(array_merge(
            $this->lessonPlanFieldRules($sourceType, true),
            $sourceType === 'upload' && $request->hasFile('document')
                ? ['document' => ['required', 'file', 'max:'.config('tich-lesson-plans.upload.max_kb', 10240), 'mimes:pdf,doc,docx']]
                : [],
        ));

        $planData = $this->lessonPlanDocuments->mapValidatedPlanData($validated, $sourceType);

        if ($sourceType === 'form') {
            abort_if(
                ($planData['form_payload']['session_rows'] ?? []) === [],
                422,
                'Add at least one row to the lesson session plan table.'
            );
        }

        if ($sourceType === 'upload' && $request->hasFile('document')) {
            $planData = array_merge($planData, $this->lessonPlanDocuments->storeUpload($staff, $request->file('document')));
        }

        $this->teaching->updateLessonPlan($plan, $staff, $planData);

        return redirect()->route('staff.dashboard', ['section' => 'lesson-plans', 'edit_plan' => $plan->id])
            ->with('status', 'Lesson plan updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonPlanFieldRules(string $sourceType, bool $updating): array
    {
        $rules = [
            'allocation_id' => $updating ? ['sometimes', 'integer'] : ['required', 'integer'],
            'lesson_title' => ['required', 'string', 'max:255'],
            'planned_date' => ['required', 'date'],
            'week_number' => ['nullable', 'integer', 'min:1'],
            'contact_hours' => ['required', 'integer', 'min:1'],
            'topics_covered' => ['nullable', 'string'],
            'competencies_targeted' => ['nullable', 'string'],
            'teaching_methods' => ['nullable', 'string', 'max:500'],
            'resources_required' => ['nullable', 'string', 'max:500'],
            'submit' => ['nullable', 'boolean'],
        ];

        if ($sourceType === 'form') {
            $rules['lesson_objectives'] = ['required', 'string'];
            $rules['competencies_targeted'] = ['required', 'string'];
            $rules['resources_required'] = ['required', 'string'];
            foreach (array_keys(config('tich-lesson-plans.form_fields', [])) as $field) {
                if (in_array($field, ['assignment', 'references'], true)) {
                    $rules[$field] = ['nullable', 'string'];
                } else {
                    $rules[$field] = ['required', 'string'];
                }
            }
            $rules['session_rows'] = ['required', 'array'];
            foreach (array_keys(config('tich-lesson-plans.session_row_columns', [])) as $column) {
                $rules['session_rows.*.'.$column] = ['nullable', 'string', 'max:5000'];
            }
        } else {
            $rules['lesson_objectives'] = ['nullable', 'string'];
        }

        return $rules;
    }

    public function storeAttendanceSession(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'venue' => ['nullable', 'string', 'max:200'],
        ]);

        $session = $this->teaching->createAttendanceSession($staff, $allocation, $validated);

        return redirect()->route('staff.dashboard', [
            'section' => 'attendance',
            'attendance_session' => $session->id,
        ])->with('status', 'Attendance session created.');
    }

    public function saveAttendance(Request $request, AttendanceSession $session): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $present = $request->input('present', []);
        $this->teaching->saveAttendance($session, $staff, is_array($present) ? $present : []);

        if ($request->boolean('lock')) {
            $this->teaching->lockAttendanceSession($session, $staff);
        }

        return redirect()->route('staff.dashboard', [
            'section' => 'attendance',
            'attendance_session' => $session->id,
        ])->with('status', $request->boolean('lock') ? 'Attendance submitted for HOD/Registrar verification.' : 'Roster saved.');
    }

    public function submitForRosterVerification(Request $request, AttendanceSession $session): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless((int) $session->recorded_by === (int) $staff->id, 403);

        app(AttendanceVerificationService::class)->verifyRoster($session, $staff);

        return back()->with('status', 'Roster submitted for verification.');
    }

    public function uploadAttendanceSheet(Request $request, AttendanceSession $session): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $request->validate([
            'signed_sheet' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if (! $request->hasFile('signed_sheet')) {
            return redirect()->route('staff.dashboard', [
                'section' => 'attendance',
                'attendance_session' => $session->id,
            ])->with('info', 'No photo chosen. The signed sheet is optional - your marks still stand.');
        }

        $this->teaching->uploadSignedSheet($session, $staff, $request->file('signed_sheet'));

        return redirect()->route('staff.dashboard', [
            'section' => 'attendance',
            'attendance_session' => $session->id,
        ])->with('status', 'Signed attendance sheet uploaded.');
    }

    public function uploadClassPhoto(Request $request, AttendanceSession $session): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $request->validate([
            'class_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if (! $request->hasFile('class_photo')) {
            return redirect()->route('staff.dashboard', [
                'section' => 'attendance',
                'attendance_session' => $session->id,
            ])->with('info', 'No photo chosen. The class photo is optional - your marks still stand.');
        }

        $this->teaching->uploadClassPhoto($session, $staff, $request->file('class_photo'));

        return redirect()->route('staff.dashboard', [
            'section' => 'attendance',
            'attendance_session' => $session->id,
        ])->with('status', 'Class photo uploaded.');
    }

    public function syncAttendanceFromTimetable(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $result = $this->attendanceGeneration->syncForStaff($staff);

        $message = $result['created'] > 0
            ? "{$result['created']} attendance session(s) created from your timetable."
            : 'Attendance sessions are already up to date with your timetable.';

        return redirect()->route('staff.dashboard', ['section' => 'attendance'])
            ->with('status', $message);
    }

    public function storeCatScore(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'assessment_name' => ['required', 'string', 'max:200'],
            'assessment_type' => ['nullable', 'string', 'max:50'],
            'max_score' => ['required', 'numeric', 'min:0.01'],
            'score_obtained' => ['required', 'numeric', 'min:0'],
            'weight_in_final' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->teaching->recordCatScore($staff, $allocation, $validated);

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
        ])->with('status', 'Score recorded.');
    }

    public function saveGradingGrid(Request $request): RedirectResponse|JsonResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'columns' => ['required', 'array'],
            'columns.*.key' => ['required', 'string'],
            'columns.*.name' => ['required', 'string'],
            'columns.*.type' => ['required', 'string'],
            'columns.*.max' => ['required', 'numeric', 'min:0.01'],
            'scores' => ['nullable', 'array'],
        ]);

        try {
            $this->assessments->saveGrid(
                $allocation,
                $staff,
                $validated['columns'],
                $validated['scores'] ?? [],
            );
        } catch (ValidationException $exception) {
            $rejected = $this->autosaveRejection($request, $exception);

            if ($rejected) {
                return $rejected;
            }

            throw $exception;
        }

        return $this->gradingSaveResponse($request, $allocation->id, 'Competency spreadsheet saved. Cumulative scores updated.');
    }

    public function saveExamMarks(Request $request): RedirectResponse|JsonResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'exam_max' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'exam_scores' => ['nullable', 'array'],
        ]);

        try {
            $this->examMarks->save(
                $allocation,
                $staff,
                $validated['exam_scores'] ?? [],
                (float) ($validated['exam_max'] ?? 100),
            );
        } catch (ValidationException $exception) {
            $rejected = $this->autosaveRejection($request, $exception);

            if ($rejected) {
                return $rejected;
            }

            throw $exception;
        }

        return $this->gradingSaveResponse($request, $allocation->id, 'Exam marks saved and final grades updated.');
    }

    public function addGradingColumn(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'assessment_name' => ['required', 'string', 'max:200'],
            'assessment_type' => ['required', 'string', 'in:'.implode(',', array_keys($this->assessments->assessmentTypeLabels()))],
            'max_score' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ], [
            'max_score.max' => 'The column maximum must be a number between 0.01 and 100.',
        ]);

        $this->assessments->addColumn(
            $allocation,
            $staff,
            $validated['assessment_name'],
            $validated['assessment_type'],
            (float) $validated['max_score'],
        );

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
        ])->with('status', $validated['assessment_name'].' is now a column in the assessment grid. Enter the marks against it.');
    }

    public function storeObjectiveAssessment(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:200'],
            'assessment_type' => ['required', 'string', 'in:mcq,true_false,matching,essay,long_answer'],
            'max_score' => ['required', 'numeric', 'min:1'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'show_results_immediately' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'allow_multiple_attempts' => ['nullable', 'boolean'],
            'max_attempts' => ['nullable', 'integer', 'min:1'],
            'questions' => ['required', 'array'],
            'questions.*.question_text' => ['nullable', 'string'],
            'questions.*.question_type' => ['nullable', 'string'],
            'questions.*.options' => ['nullable', 'string'],
            'questions.*.correct_answer' => ['nullable', 'string', 'max:500'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $questions = array_values(array_filter(
            $validated['questions'],
            fn ($row) => ! empty(trim((string) ($row['question_text'] ?? '')))
        ));

        $asDraft = $request->input('intent') === 'draft';

        $assessment = $this->objectiveGrading->createAssessment($staff, $allocation, $validated, $questions, $asDraft);

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', $asDraft
            ? 'Draft saved. Students cannot see this paper until you publish it.'
            : 'Objective assessment created. It marks itself when the availability window closes.');
    }

    /**
     * The lecturer keeps adding to a draft paper between sittings, so the same question editor
     * stands behind it. Once published the set is frozen and only the answer key stays open.
     */
    public function saveObjectiveQuestions(Request $request, ObjectiveAssessment $assessment): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = $this->allocationForPaper($request, $staff, $assessment);

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'questions' => ['required', 'array'],
            'questions.*.question_text' => ['nullable', 'string'],
            'questions.*.question_type' => ['nullable', 'string'],
            'questions.*.options' => ['nullable', 'string'],
            'questions.*.correct_answer' => ['nullable', 'string', 'max:500'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $questions = array_values(array_filter(
            $validated['questions'],
            fn ($row) => ! empty(trim((string) ($row['question_text'] ?? '')))
        ));

        $this->objectiveGrading->saveQuestions($assessment, $staff, $questions);

        return $this->objectiveRedirect($allocation->id, $assessment->id, 'Draft saved. Students still cannot see this paper.');
    }

    public function publishObjectiveAssessment(Request $request, ObjectiveAssessment $assessment): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = $this->allocationForPaper($request, $staff, $assessment);

        $this->objectiveGrading->publish($assessment, $staff);

        return $this->objectiveRedirect(
            $allocation->id,
            $assessment->id,
            'Published. Students can sit it from their portal, and it marks itself when the availability window closes.',
        );
    }

    public function printObjectivePaper(Request $request, ObjectiveAssessment $assessment): View
    {
        $this->assertPaperOwner($request, $assessment);
        $copy = $this->paperCopy($request);

        return $this->objectivePapers->page($assessment, $copy, [
            'backUrl' => $this->paperBackUrl($assessment),
            'pdfDownloadUrl' => route('staff.grading.objective.pdf', ['assessment' => $assessment->id, 'copy' => $copy]),
        ]);
    }

    public function downloadObjectivePaperPdf(Request $request, ObjectiveAssessment $assessment): StreamedResponse
    {
        $this->assertPaperOwner($request, $assessment);

        return $this->objectivePapers->download($assessment, $this->paperCopy($request));
    }

    /**
     * Only the lecturer holding the allocation prints the paper, so the marker's copy of the
     * answer key never reaches a colleague by guessing an id.
     */
    private function assertPaperOwner(Request $request, ObjectiveAssessment $assessment): void
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);
        abort_unless((int) $assessment->allocation?->staff_id === (int) $staff->id, 403);
    }

    private function paperCopy(Request $request): string
    {
        return $request->input('copy') === 'marker' ? 'marker' : 'student';
    }

    private function paperBackUrl(ObjectiveAssessment $assessment): string
    {
        return route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $assessment->unit_allocation_id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ]);
    }

    private function allocationForPaper(Request $request, ?Staff $staff, ObjectiveAssessment $assessment): UnitAllocation
    {
        abort_unless($staff, 403);

        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));

        abort_if((int) $assessment->unit_allocation_id !== (int) $allocation->id, 403);
        abort_unless(app(StaffPortalDashboardService::class)->canMarkUnit($staff, $allocation), 403);

        return $allocation;
    }

    private function objectiveRedirect(int $allocationId, int $assessmentId, string $message): RedirectResponse
    {
        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocationId,
            'objective_assessment' => $assessmentId,
            'grading_tab' => 'objective',
        ])->with('status', $message);
    }

    public function saveObjectiveResponses(Request $request): RedirectResponse|JsonResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));
        $assessment = ObjectiveAssessment::query()->findOrFail($request->integer('objective_assessment_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'objective_assessment_id' => ['required', 'integer'],
            'responses' => ['nullable', 'array'],
        ]);

        $this->objectiveGrading->saveResponses($assessment, $staff, $validated['responses'] ?? []);

        return $this->gradingSaveResponse(
            $request,
            $allocation->id,
            'Student responses saved.',
            ['objective_assessment' => $assessment->id, 'grading_tab' => 'objective'],
        );
    }

    public function runObjectiveAutoGrade(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));
        $assessment = ObjectiveAssessment::query()->findOrFail($request->integer('objective_assessment_id'));

        $count = $this->objectiveGrading->runAutoGrade($assessment, $staff, $allocation);

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', "Auto-graded {$count} submission(s). Scores synced to cumulative performance sheet.");
    }

    public function manualGradeObjectiveSubmission(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        $allocation = UnitAllocation::query()->findOrFail($request->integer('allocation_id'));
        $assessment = ObjectiveAssessment::query()->with(['questions'])->findOrFail($request->integer('objective_assessment_id'));

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'objective_assessment_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'submission_id' => ['required', 'integer'],
            'marks' => ['nullable', 'array'],
            'marks.*' => ['nullable', 'numeric', 'min:0'],
            'score_obtained' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        // A paper belongs to the unit being marked, and the student to that unit's roll.
        abort_unless($staff, 403);
        abort_unless(app(StaffPortalDashboardService::class)->canMarkUnit($staff, $allocation), 403);
        abort_unless((int) $assessment->unit_id === (int) $allocation->unit_id, 403);
        app(StaffPortalDashboardService::class)->assertStudentsAreOnRoll($allocation, [(int) $validated['student_id']]);

        $submission = \App\Models\ObjectiveSubmission::query()
            ->where('id', $validated['submission_id'])
            ->where('student_id', $validated['student_id'])
            ->where('objective_assessment_id', $assessment->id)
            ->firstOrFail();

        $totalScore = 0.0;
        if (! empty($validated['marks'])) {
            foreach ($validated['marks'] as $questionId => $mark) {
                $totalScore += (float) ($mark ?? 0);
            }
        }

        $score = $totalScore > 0 ? $totalScore : (float) ($validated['score_obtained'] ?? 0);
        $percentage = $assessment->max_score > 0 ? round((($score / $assessment->max_score) * 100), 2) : 0;

        $submission->update([
            'score_obtained' => $score,
            'percentage_score' => $percentage,
            'correct_count' => 0,
            'question_count' => $assessment->questions->count(),
            'updated_at' => now(),
        ]);

        \App\Models\CatScore::query()->updateOrCreate(
            [
                'student_id' => $submission->student_id,
                'unit_id' => $assessment->unit_id,
                'semester_id' => $assessment->semester_id,
                'assessment_name' => $assessment->name,
            ],
            [
                'assessment_type' => 'objective_'.$assessment->assessment_type,
                'max_score' => $assessment->max_score,
                'score_obtained' => $score,
                'percentage_score' => $percentage,
                'weight_in_final' => $this->assessments->weightForAssessmentType('cat', $assessment->unit),
                'recorded_by' => $staff->id,
                'recorded_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->portalService->auditService->log(
            'staff.grading.objective_manual_grade',
            'objective_submissions',
            $submission->id,
            null,
            [
                'score_obtained' => $score,
                'feedback' => $validated['feedback'],
            ],
            'Objective assessment manually graded',
            'success',
            $staff->user_id ?? $request->user()->id,
            $request
        );

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', 'Submission graded successfully.');
    }

    public function storeContent(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $validated = $request->validate([
            'unit_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:300'],
            'section_title' => ['nullable', 'string', 'max:300'],
            'lesson_number' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'content_text' => ['nullable', 'string', 'max:5000'],
            'file' => ['required', 'file', 'max:20480'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
        ]);

        $file = $request->file('file');
        $filePath = $this->files->store($file, 'learning-content', 'public');
        $originalFilename = $file->getClientOriginalName();
        $mimeType = $file->getMimeType();
        $fileSize = $file->getSize();

        $allocation = UnitAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('unit_id', (int) $validated['unit_id'])
            ->where('is_active', 1)
            ->first();

        $content = UnitContent::query()->create([
            'unit_id' => (int) $validated['unit_id'],
            'unit_allocation_id' => $allocation?->id,
            'created_by' => $staff->id,
            'title' => $validated['title'],
            'section_title' => trim((string) ($validated['section_title'] ?? '')) ?: null,
            'lesson_number' => isset($validated['lesson_number']) ? (int) $validated['lesson_number'] : null,
            'content_type' => 'document',
            'content_text' => $validated['content_text'],
            'file_path' => $filePath,
            'original_filename' => $originalFilename,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'status' => 'published',
            'published_at' => now(),
            'available_from' => isset($validated['available_from']) ? now()->parse($validated['available_from']) : null,
            'available_until' => isset($validated['available_until']) ? now()->parse($validated['available_until']) : null,
            'display_order' => 0,
        ]);

        $this->contentNotifications->notifyPublished($content);

        return redirect()->route('staff.dashboard', ['section' => 'content'])
            ->with('status', 'Learning material posted to students.');
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function gradingSaveResponse(Request $request, int $allocationId, string $message, array $query = []): RedirectResponse|JsonResponse
    {
        if ($this->isAutosaveRequest($request)) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'saved_at' => now()->toIso8601String(),
            ]);
        }

        return redirect()->route('staff.dashboard', array_merge([
            'section' => 'grading',
            'allocation' => $allocationId,
        ], $query))->with('status', $message);
    }

    private function isAutosaveRequest(Request $request): bool
    {
        return $request->header('X-Auto-Save') === '1'
            || $request->expectsJson()
            || $request->ajax();
    }

    /**
     * The autosave strip only shows a plain message, so hand it the reason the save was
     * refused rather than Laravel's generic "The given data was invalid.".
     */
    private function autosaveRejection(Request $request, ValidationException $exception): ?JsonResponse
    {
        if (! $this->isAutosaveRequest($request)) {
            return null;
        }

        return response()->json([
            'ok' => false,
            'message' => collect($exception->errors())->flatten()->first() ?? 'Could not save the marks.',
        ], 422);
    }

    public function updateObjectiveAvailability(Request $request, ObjectiveAssessment $assessment): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $allocation = UnitAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('unit_id', $assessment->unit_id)
            ->where('is_active', 1)
            ->firstOrFail();

        abort_if($assessment->unit_allocation_id !== $allocation->id, 403);

        $validated = $request->validate([
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'show_results_immediately' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
        ]);

        $assessment->update([
            'available_from' => isset($validated['available_from']) ? now()->parse($validated['available_from']) : null,
            'available_until' => isset($validated['available_until']) ? now()->parse($validated['available_until']) : null,
            'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
            'show_results_immediately' => (bool) ($validated['show_results_immediately'] ?? false),
            'shuffle_questions' => (bool) ($validated['shuffle_questions'] ?? false),
        ]);

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', 'Assessment settings updated.');
    }

    /**
     * Opens the paper for one student on their own dates - the missed or rescheduled sitting - and
     * the same form ends it again.
     */
    public function openObjectiveMakeup(Request $request, ObjectiveAssessment $assessment): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        // A lecturer can teach the same unit in more than one period, so the row the form came from
        // wins and the unit lookup only serves as the guard.
        $allocation = UnitAllocation::query()
            ->where('id', (int) $request->input('allocation_id'))
            ->where('staff_id', $staff->id)
            ->where('is_active', 1)
            ->first()
            ?? UnitAllocation::query()
                ->where('staff_id', $staff->id)
                ->where('unit_id', $assessment->unit_id)
                ->where('is_active', 1)
                ->firstOrFail();

        abort_if($assessment->unit_allocation_id !== $allocation->id, 403);

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'open_from' => ['nullable', 'date'],
            'open_until' => ['nullable', 'date', 'after_or_equal:open_from'],
            'reshuffle' => ['nullable', 'boolean'],
            'retake' => ['nullable', 'boolean'],
        ]);

        $studentId = (int) $validated['student_id'];

        if ($request->boolean('close')) {
            $this->objectiveGrading->closeMakeupWindow($assessment, $staff, $allocation, $studentId);
            $message = 'Make-up sitting closed for that student.';
        } else {
            $this->objectiveGrading->openMakeupWindow(
                $assessment,
                $staff,
                $allocation,
                $studentId,
                $validated['open_from'] ?? null,
                $validated['open_until'] ?? null,
                $request->boolean('reshuffle'),
                $request->boolean('retake'),
            );

            $message = $request->boolean('retake')
                ? 'Resit opened. Their previous attempt and its mark were cleared, and the new sitting marks itself when their window closes.'
                : 'Make-up sitting opened. The student can sit it on those dates and it marks itself when their window closes.';
        }

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', $message);
    }

    public function updateObjectiveAnswers(Request $request, ObjectiveAssessment $assessment): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());

        $allocation = UnitAllocation::query()
            ->where('staff_id', $staff->id)
            ->where('unit_id', $assessment->unit_id)
            ->where('is_active', 1)
            ->firstOrFail();

        abort_if($assessment->unit_allocation_id !== $allocation->id, 403);

        $validated = $request->validate([
            'allocation_id' => ['required', 'integer'],
            'objective_assessment_id' => ['required', 'integer'],
            'correct_answers' => ['nullable', 'array'],
            'correct_answers.*' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($validated['correct_answers'] ?? [] as $questionId => $answer) {
            \App\Models\ObjectiveQuestion::query()
                ->where('objective_assessment_id', $assessment->id)
                ->where('id', (int) $questionId)
                ->update(['correct_answer' => (string) $answer]);
        }

        return redirect()->route('staff.dashboard', [
            'section' => 'grading',
            'allocation' => $allocation->id,
            'objective_assessment' => $assessment->id,
            'grading_tab' => 'objective',
        ])->with('status', 'Answer key updated. You can now click Mark to grade all students.');
    }

    public function storeExamPaper(Request $request): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);

        $validated = $request->validate([
            'unit_id' => ['required', 'integer'],
            'semester_id' => ['required', 'integer'],
            'exam_type' => ['required', 'in:main,supplementary,special'],
            'version' => ['required', 'in:A,B'],
            'draft_file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx'],
            'auto_table' => ['nullable', 'boolean'],
        ]);

        $paper = app(\App\Services\ExaminationPaperService::class)->submitDraft(
            $staff,
            $validated,
            $request->file('draft_file'),
            $request->boolean('auto_table', true),
        );

        return redirect()->route('staff.dashboard', ['section' => 'exam-papers'])
            ->with('status', $paper->status === 'tabled'
                ? 'Exam paper submitted and tabled for moderation.'
                : 'Exam paper saved as draft.');
    }

    public function tableExamPaper(Request $request, \App\Models\ExaminationPaper $examinationPaper): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);

        app(\App\Services\ExaminationPaperService::class)->tableForModeration($examinationPaper, $staff);

        return redirect()->route('staff.dashboard', ['section' => 'exam-papers'])
            ->with('status', 'Exam paper tabled for moderation.');
    }

    public function moderateExamPaper(Request $request, \App\Models\ExaminationPaper $examinationPaper): RedirectResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);

        $validated = $request->validate([
            'moderated_file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        app(\App\Services\ExaminationPaperService::class)->moderate(
            $examinationPaper,
            $staff,
            $request->file('moderated_file'),
            $validated['notes'] ?? null,
        );

        return redirect()->route('staff.dashboard', ['section' => 'exam-papers'])
            ->with('status', 'Exam paper moderated.');
    }

    public function downloadExamPaper(Request $request, \App\Models\ExaminationPaper $examinationPaper, string $kind = 'draft'): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);
        abort_unless(in_array($kind, ['draft', 'moderated', 'approved'], true), 404);

        $papers = app(\App\Services\ExaminationPaperService::class);
        $canAccess = $papers->canViewPaper($staff, $examinationPaper);

        abort_unless($canAccess, 403);

        $path = $this->files->relativePath($examinationPaper->filePathFor($kind));
        abort_unless($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->download($path, basename($path));
    }

    public function viewContent(Request $request, UnitContent $content): StreamedResponse
    {
        $this->authorizeStaffContent($request, $content);

        return app(StudentUnitContentAccessService::class)->inlineFileResponse($content);
    }

    public function downloadContent(Request $request, UnitContent $content): StreamedResponse
    {
        $this->authorizeStaffContent($request, $content);

        return app(StudentUnitContentAccessService::class)->downloadFileResponse($content);
    }

    /**
     * A posted note is only readable by the lecturer who posted it or a colleague teaching the same unit.
     */
    private function authorizeStaffContent(Request $request, UnitContent $content): void
    {
        $staff = $this->portalService->staffForUser($request->user());
        abort_unless($staff, 403);

        if ((int) $content->created_by === (int) $staff->id) {
            return;
        }

        abort_unless(
            UnitAllocation::query()
                ->where('staff_id', $staff->id)
                ->where('unit_id', $content->unit_id)
                ->where('is_active', 1)
                ->exists(),
            403
        );
    }
}
