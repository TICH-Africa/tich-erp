<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Qa\CourseEvaluation\QaEvaluationAssignment;
use App\Models\Qa\CourseEvaluation\QaEvaluationForm;
use App\Models\Qa\CourseEvaluation\QaEvaluationQuestionResponse;
use App\Models\Qa\CourseEvaluation\QaEvaluationSubmission;
use App\Services\Qa\QaCourseEvaluationService;
use App\Services\StudentPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class QaCourseEvaluationPortalController extends Controller
{
    public function __construct(
        protected StudentPortalService $portalService,
        protected QaCourseEvaluationService $evaluationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        if (!Schema::hasTable('qa_evaluation_forms')) {
            return response()->json(['forms' => [], 'my_submissions' => []]);
        }

        $forms = $this->evaluationService->getStudentAvailableForms($student);

        $mySubmissions = QaEvaluationSubmission::query()
            ->where('student_id', $student->id)
            ->with(['form', 'assignment.unit', 'assignment.staff'])
            ->orderByDesc('submitted_at')
            ->limit(30)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'form_id' => $s->form_id,
                'form_title' => $s->form?->title,
                'assignment_id' => $s->assignment_id,
                'unit_id' => $s->unit_id,
                'unit_code' => $s->unit?->unit_code,
                'unit_name' => $s->unit?->unit_name,
                'staff_id' => $s->staff_id,
                'staff_name' => $s->staff?->fullName(),
                'status' => $s->status,
                'overall_rating' => $s->overall_rating,
                'submitted_at' => $s->submitted_at?->toIso8601String(),
                'completion_percentage' => $s->getCompletionPercentage(),
            ]);

        return response()->json([
            'forms' => $forms,
            'my_submissions' => $mySubmissions,
        ]);
    }

    public function show(Request $request, int $formId): JsonResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        $assignment = QaEvaluationAssignment::query()
            ->where('form_id', $formId)
            ->where('is_active', true)
            ->whereIn('unit_id', $this->evaluationService->getStudentRegisteredUnitIds($student))
            ->whereHas('form', function ($q) {
                $q->where('status', QaEvaluationForm::STATUS_PUBLISHED);
            })
            ->with(['form.sections.questions', 'unit', 'staff'])
            ->first();

        abort_if(!$assignment, 404, 'Evaluation not found or not available to you.');

        $form = $assignment->form;

        // Check if form is open
        if (!$form->isOpen()) {
            return response()->json([
                'message' => 'This evaluation is not currently open.',
                'opens_at' => $form->opens_at?->toIso8601String(),
                'closes_at' => $form->closes_at?->toIso8601String(),
            ], 422);
        }

        // Check for existing submission
        $existingSubmission = QaEvaluationSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $responseData = [
            'assignment_id' => $assignment->id,
            'form_id' => $form->id,
            'form_title' => $form->title,
            'form_description' => $form->description,
            'unit' => [
                'id' => $assignment->unit->id,
                'code' => $assignment->unit->unit_code,
                'name' => $assignment->unit->unit_name,
            ],
            'staff' => $assignment->staff ? [
                'id' => $assignment->staff->id,
                'name' => $assignment->staff->fullName(),
            ] : null,
            'is_anonymous' => $form->is_anonymous,
            'opens_at' => $form->opens_at?->toIso8601String(),
            'closes_at' => $form->closes_at?->toIso8601String(),
            'sections' => $form->sections->map(function ($section) {
                return [
                    'id' => $section->id,
                    'title' => $section->title,
                    'description' => $section->description,
                    'sort_order' => $section->sort_order,
                    'questions' => $section->questions->map(function ($question) {
                        return [
                            'id' => $question->id,
                            'type' => $question->type,
                            'question_text' => $question->question_text,
                            'help_text' => $question->help_text,
                            'options' => $question->getOptions(),
                            'grid_rows' => $question->getGridRows(),
                            'grid_columns' => $question->getGridColumns(),
                            'scale_min' => $question->getScaleMin(),
                            'scale_max' => $question->getScaleMax(),
                            'scale_labels' => $question->getScaleLabels(),
                            'is_required' => $question->is_required,
                            'sort_order' => $question->sort_order,
                            'validation' => $question->getValidationRules(),
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
            'existing_submission' => $existingSubmission ? [
                'id' => $existingSubmission->id,
                'status' => $existingSubmission->status,
                'submitted_at' => $existingSubmission->submitted_at?->toIso8601String(),
                'completion_percentage' => $existingSubmission->getCompletionPercentage(),
                'responses' => $existingSubmission->responses ?? [],
            ] : null,
        ];

        return response()->json($responseData);
    }

    /** Render the QA-authored form in the student web portal. */
    public function showForm(Request $request, int $formId): View|RedirectResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        $registeredUnitIds = $this->evaluationService->getStudentRegisteredUnitIds($student);
        $assignmentQuery = QaEvaluationAssignment::query()
            ->where('form_id', $formId)
            ->where('is_active', true)
            ->whereIn('unit_id', $registeredUnitIds)
            ->whereHas('form', fn ($query) => $query->where('status', QaEvaluationForm::STATUS_PUBLISHED))
            ->with(['form.sections.questions', 'unit', 'staff']);

        if ($request->filled('assignment_id')) {
            $assignmentQuery->whereKey($request->integer('assignment_id'));
        }

        $assignment = $assignmentQuery->firstOrFail();
        $form = $assignment->form;
        if ($this->evaluationService->studentHasSubmittedForm($student, $form)) {
            return redirect()->route('portal.dashboard', ['section' => 'evaluations'])
                ->with('status', 'You have already submitted this evaluation.');
        }

        $submission = QaEvaluationSubmission::query()->firstOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            [
                'form_id' => $form->id,
                'unit_id' => $assignment->unit_id,
                'semester_id' => $assignment->semester_id,
                'staff_id' => $assignment->staff_id,
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );

        if ($submission->status === 'submitted') {
            return redirect()->route('portal.dashboard', ['section' => 'evaluations'])
                ->with('status', 'You have already submitted this evaluation.');
        }
        abort_unless($form->isOpen(), 403, 'This evaluation is not currently open.');

        $responses = $submission->questionResponses()->get()->keyBy('question_id');
        return view('portal.qa-evaluations.fill', compact('form', 'assignment', 'submission', 'responses'));
    }

    /** Save student answers and calculate the lecturer rating from scorable answers. */
    public function submitForm(Request $request, int $formId): RedirectResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);
        $validated = $request->validate([
            'assignment_id' => 'required|integer|exists:qa_evaluation_assignments,id',
            'responses' => 'nullable|array',
        ]);

        $assignment = QaEvaluationAssignment::query()
            ->whereKey($validated['assignment_id'])
            ->where('form_id', $formId)
            ->where('is_active', true)
            ->whereIn('unit_id', $this->evaluationService->getStudentRegisteredUnitIds($student))
            ->with(['form.sections.questions'])
            ->firstOrFail();
        $form = $assignment->form;
        abort_if($this->evaluationService->studentHasSubmittedForm($student, $form), 403, 'You have already submitted this evaluation.');
        abort_unless($form->isOpen(), 403, 'This evaluation is not currently open.');

        $submission = QaEvaluationSubmission::query()->firstOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            [
                'form_id' => $form->id,
                'unit_id' => $assignment->unit_id,
                'semester_id' => $assignment->semester_id,
                'staff_id' => $assignment->staff_id,
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );
        abort_unless($submission->status === 'in_progress', 403, 'This evaluation has already been submitted.');

        $submittedResponses = $validated['responses'] ?? [];
        $questions = $form->questions()->get()->keyBy(fn ($question) => (string) $question->id);
        $problems = [];

        foreach ($questions as $question) {
            $answer = $submittedResponses[$question->id] ?? [];
            $text = trim((string) ($answer['answer_text'] ?? ''));
            $value = $answer['answer_value'] ?? null;
            $upload = $request->file("responses.{$question->id}.file");
            $hasAnswer = $text !== '' || $upload !== null || (is_array($value) && count(array_filter($value, fn ($item) => $item !== '' && $item !== null && $item !== [])) > 0);

            $gridRows = $question->type === 'grid' ? $question->getGridRows() : [];
            $gridMissingRow = $question->type === 'grid' && $question->is_required && collect($gridRows)->contains(function ($row, $index) use ($value) {
                $rowId = $row['id'] ?? $row['value'] ?? $index;
                return !is_array($value) || empty($value[$rowId]);
            });
            if ($question->is_required && (!$hasAnswer || $gridMissingRow)) {
                $problems[] = $question->question_text;
                continue;
            }
            if (!$hasAnswer) {
                continue;
            }

            // Grid values are submitted as row-id => column-id; other types use
            // the answer_value shape consumed by QaCourseEvaluationService.
            if ($question->type === 'grid' && isset($value['rows']) && is_array($value['rows'])) {
                $value = $value['rows'];
            }
            if ($upload) {
                $text = $upload->store('qa-evaluations/'.$formId, 'local');
            }
            QaEvaluationQuestionResponse::query()->updateOrCreate(
                ['submission_id' => $submission->id, 'question_id' => $question->id],
                ['answer_text' => $text !== '' ? $text : null, 'answer_value' => $value]
            );
        }

        if ($problems) {
            return back()->withInput()->withErrors(['responses' => 'Please answer each required question: '.implode('; ', $problems)]);
        }

        $responseCache = $submission->questionResponses()->get()->mapWithKeys(fn ($response) => [
            $response->question_id => ['answer_text' => $response->answer_text, 'answer_value' => $response->answer_value],
        ])->all();
        $submission->update(['responses' => $responseCache]);
        $scores = $this->evaluationService->computeSubmissionScores($submission);

        DB::transaction(function () use ($submission, $scores) {
            $questionScores = collect($scores['computed_scores'] ?? [])->flatMap(
                fn ($section) => $section['questions'] ?? []
            )->keyBy('question_id');
            foreach ($submission->questionResponses as $response) {
                if ($questionScores->has($response->question_id)) {
                    $response->update(['score' => $questionScores[$response->question_id]['score']]);
                }
            }
            $submission->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'computed_scores' => $scores['computed_scores'],
                'overall_rating' => $scores['overall_rating'],
            ]);
        });

        return redirect()->route('portal.dashboard', ['section' => 'evaluations'])
            ->with('status', 'Thank you. Your course evaluation has been submitted.');
    }

    public function start(Request $request, int $formId): JsonResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        $assignment = QaEvaluationAssignment::query()
            ->where('form_id', $formId)
            ->where('is_active', true)
            ->whereIn('unit_id', $this->evaluationService->getStudentRegisteredUnitIds($student))
            ->whereHas('form', function ($q) {
                $q->where('status', QaEvaluationForm::STATUS_PUBLISHED);
            })
            ->first();

        abort_if(!$assignment, 404, 'Evaluation not found or not available to you.');

        $form = $assignment->form;
        abort_unless($form->isOpen(), 422, 'This evaluation is not currently open.');

        $submission = QaEvaluationSubmission::query()->firstOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'form_id' => $form->id,
                'unit_id' => $assignment->unit_id,
                'semester_id' => $assignment->semester_id,
                'staff_id' => $assignment->staff_id,
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );

        return response()->json([
            'submission_id' => $submission->id,
            'status' => $submission->status,
            'started_at' => $submission->started_at?->toIso8601String(),
        ]);
    }

    public function saveResponse(Request $request, int $formId): JsonResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        $validated = $request->validate([
            'assignment_id' => 'required|exists:qa_evaluation_assignments,id',
            'question_id' => 'required|exists:qa_evaluation_questions,id',
            'answer_text' => 'nullable|string',
            'answer_value' => 'nullable|array',
        ]);

        $submission = QaEvaluationSubmission::query()
            ->where('assignment_id', $validated['assignment_id'])
            ->where('student_id', $student->id)
            ->first();

        abort_if(!$submission, 404, 'Submission not found. Start the evaluation first.');
        abort_unless($submission->status === 'in_progress', 422, 'This submission has already been submitted.');

        // Update the question response
        QaEvaluationQuestionResponse::query()->updateOrCreate(
            [
                'submission_id' => $submission->id,
                'question_id' => $validated['question_id'],
            ],
            [
                'answer_text' => $validated['answer_text'] ?? null,
                'answer_value' => $validated['answer_value'] ?? null,
            ]
        );

        // Update submission responses cache
        $responses = $submission->questionResponses()
            ->with('question')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->question_id => [
                'answer_text' => $r->answer_text,
                'answer_value' => $r->answer_value,
            ]])
            ->toArray();

        $submission->update(['responses' => $responses]);

        return response()->json([
            'success' => true,
            'completion_percentage' => $submission->getCompletionPercentage(),
        ]);
    }

    public function submit(Request $request, int $formId): JsonResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_if(!$student, 404);

        $validated = $request->validate([
            'assignment_id' => 'required|exists:qa_evaluation_assignments,id',
        ]);

        $submission = QaEvaluationSubmission::query()
            ->where('assignment_id', $validated['assignment_id'])
            ->where('student_id', $student->id)
            ->first();

        abort_if(!$submission, 404, 'Submission not found.');
        abort_unless($submission->status === 'in_progress', 422, 'This submission has already been submitted.');

        // Validate required questions
        $form = $submission->form;
        $requiredQuestions = $form->questions()->where('is_required', true)->pluck('id')->toArray();
        $answeredQuestions = array_keys($submission->responses ?? []);

        $missingRequired = array_diff($requiredQuestions, $answeredQuestions);
        if (!empty($missingRequired)) {
            return response()->json([
                'message' => 'Please answer all required questions.',
                'missing_questions' => $missingRequired,
            ], 422);
        }

        // Compute scores
        $scores = $this->evaluationService->computeSubmissionScores($submission);

        // Update submission
        $submission->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'computed_scores' => $scores['computed_scores'],
            'overall_rating' => $scores['overall_rating'],
        ]);

        // Store question responses with scores
        foreach ($submission->questionResponses as $response) {
            $question = $response->question;
            if ($question && $question->isScorable()) {
                $score = $this->evaluationService->computeQuestionScore($question, $response);
                $response->update(['score' => $score]);
            }
        }

        return response()->json([
            'message' => 'Thank you for completing the evaluation.',
            'submission' => [
                'id' => $submission->id,
                'status' => $submission->status,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
                'overall_rating' => $submission->overall_rating,
            ],
        ]);
    }
}
