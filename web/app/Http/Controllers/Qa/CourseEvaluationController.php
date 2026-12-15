<?php

namespace App\Http\Controllers\Qa;

use App\Http\Controllers\Controller;
use App\Models\Qa\CourseEvaluation\QaEvaluationForm;
use App\Models\Qa\CourseEvaluation\QaEvaluationQuestion;
use App\Models\Qa\CourseEvaluation\QaEvaluationReport;
use App\Models\Qa\CourseEvaluation\QaEvaluationSection;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Unit;
use App\Services\Qa\QaCourseEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseEvaluationController extends Controller
{
    public function __construct(
        protected QaCourseEvaluationService $evaluationService,
    ) {}

    // Form Management
    public function index(Request $request): View
    {
        $forms = QaEvaluationForm::query()
            ->with(['semester', 'semesters.academicYear', 'createdBy', 'publishedBy', 'sections.questions'])
            ->withCount(['submissions as submitted_count' => function ($q) {
                $q->where('status', 'submitted');
            }])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('qa.course-evaluations.index', [
            'forms' => $forms,
        ]);
    }

    public function create(Request $request): View
    {
        $semesters = Semester::query()
            ->with('academicYear')
            ->whereBetween('semester_number', [1, 10])
            ->orderByDesc('academic_year_id')
            ->orderBy('semester_number')
            ->get();
        return view('qa.course-evaluations.create', [
            'semesters' => $semesters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'semester_ids' => 'required|array|min:1',
            'semester_ids.*' => 'required|integer|distinct|exists:semesters,id',
            'opens_at' => 'nullable|date',
            'closes_at' => 'nullable|date|after:opens_at',
            'is_anonymous' => 'nullable|boolean',
            'allow_multiple_submissions' => 'nullable|boolean',
        ]);

        $semesterIds = array_map('intval', $validated['semester_ids']);
        $form = DB::transaction(function () use ($validated, $semesterIds, $request) {
            $form = QaEvaluationForm::query()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'semester_id' => $semesterIds[0],
                'opens_at' => $validated['opens_at'] ?? null,
                'closes_at' => $validated['closes_at'] ?? null,
                'is_anonymous' => $request->boolean('is_anonymous', true),
                'allow_multiple_submissions' => $request->boolean('allow_multiple_submissions', false),
                'created_by_user_id' => $request->user()->id,
                'status' => QaEvaluationForm::STATUS_DRAFT,
            ]);
            $form->semesters()->sync($semesterIds);

            return $form;
        });

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Evaluation form created. Add sections and questions.');
    }

    public function edit(Request $request, QaEvaluationForm $form): View
    {
        $form->load(['sections.questions', 'semesters']);
        $semesters = Semester::query()
            ->with('academicYear')
            ->whereBetween('semester_number', [1, 10])
            ->orderByDesc('academic_year_id')
            ->orderBy('semester_number')
            ->get();

        return view('qa.course-evaluations.edit', [
            'form' => $form,
            'semesters' => $semesters,
            'selectedSemesterIds' => $form->semesters->isNotEmpty()
                ? $form->semesters->pluck('id')->map(fn ($id) => (int) $id)->all()
                : ($form->semester_id ? [(int) $form->semester_id] : []),
            'canEditQuestions' => $form->canEditQuestions(),
            'questionTypes' => $this->getQuestionTypes(),
        ]);
    }

    public function update(Request $request, QaEvaluationForm $form): RedirectResponse
    {
        abort_unless($form->isEditable(), 422, 'Cannot edit a published form.');

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'semester_ids' => 'required|array|min:1',
            'semester_ids.*' => 'required|integer|distinct|exists:semesters,id',
            'opens_at' => 'nullable|date',
            'closes_at' => 'nullable|date|after:opens_at',
            'is_anonymous' => 'nullable|boolean',
            'allow_multiple_submissions' => 'nullable|boolean',
        ]);

        $semesterIds = array_map('intval', $validated['semester_ids']);
        DB::transaction(function () use ($form, $validated, $semesterIds, $request) {
            $form->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'semester_id' => $semesterIds[0],
                'opens_at' => $validated['opens_at'] ?? null,
                'closes_at' => $validated['closes_at'] ?? null,
                'is_anonymous' => $request->boolean('is_anonymous', true),
                'allow_multiple_submissions' => $request->boolean('allow_multiple_submissions', false),
            ]);
            $form->semesters()->sync($semesterIds);
        });

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Evaluation form updated.');
    }

    public function publish(Request $request, QaEvaluationForm $form): RedirectResponse
    {
        abort_unless($form->isEditable(), 422, 'Form is already published.');

        $validated = $request->validate([
            'opens_at' => 'nullable|date',
            'closes_at' => 'nullable|date|after:opens_at',
        ]);

        $form->update([
            'status' => QaEvaluationForm::STATUS_PUBLISHED,
            'published_by_user_id' => $request->user()->id,
            'publisher_name' => $request->user()->name,
            'published_at' => now(),
            'opens_at' => $validated['opens_at'] ?? $form->opens_at,
            'closes_at' => $validated['closes_at'] ?? $form->closes_at,
        ]);
        $this->evaluationService->ensureAutomaticAssignments($form);

        return redirect()
            ->route('qa.course-evaluations.show', $form)
            ->with('success', 'Evaluation form published and automatically assigned to registered course units and their lecturers.');
    }

    public function close(Request $request, QaEvaluationForm $form): RedirectResponse
    {
        abort_unless($form->status === QaEvaluationForm::STATUS_PUBLISHED, 422, 'Only published forms can be closed.');

        $form->update([
            'status' => QaEvaluationForm::STATUS_CLOSED,
            'closes_at' => now(),
        ]);

        return redirect()
            ->route('qa.course-evaluations.show', $form)
            ->with('success', 'Evaluation form closed.');
    }

    public function reopen(Request $request, QaEvaluationForm $form): RedirectResponse
    {
        abort_unless(in_array($form->status, [QaEvaluationForm::STATUS_PUBLISHED, QaEvaluationForm::STATUS_CLOSED], true), 422, 'Only published or closed forms can be reopened.');

        DB::transaction(function () use ($form) {
            $form->assignments()->update(['is_active' => false]);
            $form->update([
                'status' => QaEvaluationForm::STATUS_DRAFT,
                'opens_at' => null,
                'closes_at' => null,
            ]);
        });

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Form reopened. Existing student responses are preserved. Change the target semesters, save, then publish it again.');
    }

    public function show(Request $request, QaEvaluationForm $form): View
    {
        $form->load(['semester', 'createdBy', 'publishedBy', 'sections.questions', 'assignments.unit', 'assignments.staff', 'assignments.semester']);

        $form->loadMissing('semesters.academicYear');

        return view('qa.course-evaluations.show', [
            'form' => $form,
        ]);
    }

    // Section Management
    public function storeSection(Request $request, QaEvaluationForm $form): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'is_required' => 'nullable|boolean',
        ]);

        $maxSort = $form->sections()->max('sort_order') ?? 0;

        $section = QaEvaluationSection::query()->create([
            'form_id' => $form->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $maxSort + 1,
            'is_required' => $request->boolean('is_required', false),
        ]);

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Section added.');
    }

    public function updateSection(Request $request, QaEvaluationForm $form, QaEvaluationSection $section): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'is_required' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $section->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_required' => $request->boolean('is_required', false),
            'sort_order' => $validated['sort_order'] ?? $section->sort_order,
        ]);

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Section updated.');
    }

    public function destroySection(QaEvaluationForm $form, QaEvaluationSection $section): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $section->delete();

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Section deleted.');
    }

    // Question Management
    public function storeQuestion(Request $request, QaEvaluationForm $form, QaEvaluationSection $section): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');
        abort_unless((int) $section->form_id === (int) $form->id, 404);

        $validated = $request->validate([
            'questions' => 'required|array|min:1',
            'questions.*.type' => 'required|string|in:picker,dropdown,short_answer,long_answer,grid,scale,yes_no,checkbox,file_upload',
            'questions.*.question_text' => 'required|string',
            'questions.*.is_required' => 'nullable|boolean',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*.label' => 'nullable|string|max:255',
            'questions.*.options.*.id' => 'nullable|string|max:255',
            'questions.*.options.*.value' => 'nullable|string|max:255',
            'questions.*.options.*.score' => 'nullable|numeric',
            'questions.*.options.rows' => 'nullable|array',
            'questions.*.options.rows.*.label' => 'nullable|string|max:255',
            'questions.*.options.rows.*.id' => 'nullable|string|max:255',
            'questions.*.options.columns' => 'nullable|array',
            'questions.*.options.columns.*.label' => 'nullable|string|max:255',
            'questions.*.options.columns.*.id' => 'nullable|string|max:255',
            'questions.*.options.columns.*.score' => 'nullable|numeric',
            'questions.*.options.min' => 'nullable|integer|min:0',
            'questions.*.options.max' => 'nullable|integer|min:1',
        ]);

        $questions = array_values($validated['questions']);
        foreach ($questions as $index => $question) {
            if ($question['type'] === 'grid') {
                $hasRows = collect($question['options']['rows'] ?? [])->contains(fn ($row) => trim((string) ($row['label'] ?? '')) !== '');
                $hasColumns = collect($question['options']['columns'] ?? [])->contains(fn ($column) => trim((string) ($column['label'] ?? '')) !== '');
                if (!$hasRows || !$hasColumns) {
                    return back()
                        ->withInput()
                        ->withErrors(["questions.{$index}.options" => 'Add at least one statement and one response choice to the grid.']);
                }
            }
            if (in_array($question['type'], ['picker', 'dropdown', 'checkbox'], true)) {
                $choices = collect($question['options'] ?? [])
                    ->filter(fn ($option) => is_array($option) && trim((string) ($option['label'] ?? '')) !== '');
                if ($choices->count() < 2) {
                    return back()
                        ->withInput()
                        ->withErrors(["questions.{$index}.options" => 'Add at least two answer choices for this question.']);
                }
            }
        }

        $firstSortOrder = (int) ($section->questions()->max('sort_order') ?? 0) + 1;
        $now = now();
        $records = [];

        foreach ($questions as $offset => $question) {
            $type = $question['type'];
            $options = $question['options'] ?? [];

            if (in_array($type, ['picker', 'dropdown', 'checkbox'], true)) {
                $options = collect($options)
                    ->filter(fn ($option) => is_array($option) && trim((string) ($option['label'] ?? '')) !== '')
                    ->values()
                    ->map(fn ($option, $index) => [
                        'id' => (string) ($option['id'] ?? $option['value'] ?? $index),
                        'value' => (string) ($option['value'] ?? $option['label']),
                        'label' => trim((string) $option['label']),
                        'score' => isset($option['score']) && $option['score'] !== '' ? (float) $option['score'] : null,
                    ])->all();
            } elseif ($type === 'scale') {
                $options = [
                    'min' => (int) ($options['min'] ?? 1),
                    'max' => (int) ($options['max'] ?? 5),
                ];
            } elseif ($type === 'grid') {
                $options = [
                    'rows' => collect($options['rows'] ?? [])
                        ->filter(fn ($row) => trim((string) ($row['label'] ?? '')) !== '')
                        ->values()
                        ->map(fn ($row, $index) => ['id' => $row['id'] ?? 'row-'.$index, 'label' => trim($row['label'])])
                        ->all(),
                    'columns' => collect($options['columns'] ?? [])
                        ->filter(fn ($column) => trim((string) ($column['label'] ?? '')) !== '')
                        ->values()
                        ->map(fn ($column, $index) => [
                            'id' => $column['id'] ?? 'column-'.$index,
                            'label' => trim($column['label']),
                            'score' => isset($column['score']) && $column['score'] !== '' ? (float) $column['score'] : 1,
                        ])->all(),
                ];
            } else {
                $options = null;
            }

            $records[] = [
                'section_id' => $section->id,
                'type' => $type,
                'question_text' => $question['question_text'],
                'help_text' => null,
                'options' => $options === null ? null : json_encode($options, JSON_THROW_ON_ERROR),
                'validation' => null,
                'is_required' => !empty($question['is_required']),
                'sort_order' => $firstSortOrder + $offset,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($records): void {
            \Illuminate\Support\Facades\DB::table('qa_evaluation_questions')->insert($records);
        });
        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', count($questions) . ' question(s) added.');
    }
    public function updateQuestion(Request $request, QaEvaluationForm $form, QaEvaluationQuestion $question): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $validated = $request->validate([
            'type' => 'required|string|in:picker,dropdown,short_answer,long_answer,grid,scale,yes_no,checkbox,file_upload',
            'question_text' => 'required|string',
            'help_text' => 'nullable|string',
            'options' => 'nullable|array',
            'validation' => 'nullable|array',
            'is_required' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $question->update([
            'type' => $validated['type'],
            'question_text' => $validated['question_text'],
            'help_text' => $validated['help_text'] ?? null,
            'options' => $validated['options'] ?? null,
            'validation' => $validated['validation'] ?? null,
            'is_required' => $request->boolean('is_required', false),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? $question->sort_order,
        ]);

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Question updated.');
    }

    public function destroyQuestion(QaEvaluationForm $form, QaEvaluationQuestion $question): RedirectResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $question->delete();

        return redirect()
            ->route('qa.course-evaluations.edit', $form)
            ->with('success', 'Question deleted.');
    }

    public function respondents(Request $request, QaEvaluationForm $form): View
    {
        $query = $form->submissions()
            ->where('status', 'submitted')
            ->with(['assignment.unit', 'assignment.staff', 'student', 'questionResponses.question.section'])
            ->orderByDesc('submitted_at');

        if ($request->filled('assignment_id')) {
            $query->where('assignment_id', $request->integer('assignment_id'));
        }

        $submissions = $query->get();
        $submissions->each(function ($submission, $index) use ($form) {
            $submission->respondent_label = $form->is_anonymous
                ? 'Respondent '.($index + 1)
                : ($submission->student?->fullName() ?? 'Student');
            $submission->display_responses = $submission->questionResponses
                ->sortBy(fn ($response) => [
                    $response->question?->section?->sort_order ?? 0,
                    $response->question?->sort_order ?? 0,
                ])
                ->map(fn ($response) => [
                    'question' => $response->question?->question_text ?? 'Question',
                    'answer' => $this->formatEvaluationAnswer($response),
                ])
                ->values();
        });

        return view('qa.course-evaluations.respondents', [
            'form' => $form,
            'submissions' => $submissions,
            'assignmentId' => $request->integer('assignment_id') ?: null,
        ]);
    }

    private function formatEvaluationAnswer(\App\Models\Qa\CourseEvaluation\QaEvaluationQuestionResponse $response): mixed
    {
        $question = $response->question;
        if (!$question) {
            return $response->answer_text ?? $response->answer_value;
        }

        $value = $response->answer_value ?? [];
        if (in_array($question->type, ['short_answer', 'long_answer'], true)) {
            return $response->answer_text;
        }
        if ($question->type === 'file_upload') {
            return $response->answer_text ? 'File attached' : 'No file attached';
        }
        if ($question->type === 'scale' || $question->type === 'yes_no') {
            return $value['value'] ?? $response->answer_text ?? '—';
        }
        if (in_array($question->type, ['picker', 'dropdown'], true)) {
            $selected = $value['option_id'] ?? null;
            foreach ($question->getOptions() as $index => $option) {
                if ((string) ($option['id'] ?? $option['value'] ?? $index) === (string) $selected) {
                    return $option['label'] ?? $option['text'] ?? (string) $selected;
                }
            }
            return $selected ?? '—';
        }
        if ($question->type === 'checkbox') {
            $selected = $value['selected'] ?? [];
            return collect($selected)->map(function ($selectedId) use ($question) {
                foreach ($question->getOptions() as $index => $option) {
                    if ((string) ($option['id'] ?? $option['value'] ?? $index) === (string) $selectedId) {
                        return $option['label'] ?? $option['text'] ?? (string) $selectedId;
                    }
                }
                return (string) $selectedId;
            })->values()->all();
        }
        if ($question->type === 'grid') {
            $rows = [];
            foreach ($question->getGridRows() as $index => $row) {
                $rowId = $row['id'] ?? $row['value'] ?? $index;
                $selectedColumn = $value[$rowId] ?? ($value['rows'][$rowId] ?? null);
                if ($selectedColumn === null) continue;
                $columnLabel = $selectedColumn;
                foreach ($question->getGridColumns() as $columnIndex => $column) {
                    if ((string) ($column['id'] ?? $column['value'] ?? $columnIndex) === (string) $selectedColumn) {
                        $columnLabel = $column['label'] ?? $column['text'] ?? $selectedColumn;
                        break;
                    }
                }
                $rows[] = ['row' => $row['label'] ?? $row['text'] ?? ('Statement '.($index + 1)), 'answer' => $columnLabel];
            }
            return $rows;
        }

        return $response->answer_text ?? $value;
    }

    // Reports
    public function reports(Request $request, QaEvaluationForm $form): View
    {
        $form->load('assignments');
        $assignments = $form->assignments;
        $unitIds = $assignments->pluck('unit_id')->filter()->unique()->values();
        $staffIds = $assignments->pluck('staff_id')->filter()->unique()->values();

        $units = Unit::query()
            ->whereIn('id', $unitIds)
            ->orderBy('unit_code')
            ->get();

        $staff = Staff::query()
            ->whereIn('id', $staffIds)
            ->with('user')
            ->orderBy('surname')
            ->get();

        $semesters = $form->semesters()->with('academicYear')->get();
        if ($semesters->isEmpty() && $form->semester_id) {
            $semesters = Semester::query()->with('academicYear')->whereKey($form->semester_id)->get();
        }
        $savedReports = QaEvaluationReport::query()
            ->where('form_id', $form->id)
            ->with(['unit', 'staff', 'semester', 'generatedBy'])
            ->orderByDesc('generated_at')
            ->limit(10)
            ->get();

        return view('qa.course-evaluations.reports', [
            'form' => $form,
            'units' => $units,
            'staff' => $staff,
            'semesters' => $semesters,
            'savedReports' => $savedReports,
        ]);
    }

    public function generateReport(Request $request, QaEvaluationForm $form): JsonResponse
    {
        $validated = $request->validate([
            'unit_id' => 'nullable|exists:units,id',
            'staff_id' => 'nullable|exists:staff,id',
            'semester_id' => 'required|exists:semesters,id',
            'report_type' => 'required|string|in:summary,detailed,lecturer,unit,institutional',
        ]);

        $unit = !empty($validated['unit_id']) ? Unit::find($validated['unit_id']) : null;
        $staff = !empty($validated['staff_id']) ? Staff::find($validated['staff_id']) : null;
        $semester = Semester::find($validated['semester_id'] ?? $form->semester_id);

        $reportData = $this->evaluationService->generateReport(
            $form,
            $unit,
            $staff,
            $semester,
            $validated['report_type']
        );

        // Save report
        $report = QaEvaluationReport::query()->create([
            'form_id' => $form->id,
            'unit_id' => $unit?->id,
            'staff_id' => $staff?->id,
            'semester_id' => $semester?->id,
            'report_type' => $validated['report_type'],
            'report_data' => $reportData,
            'charts_data' => $reportData['charts'] ?? [],
            'generated_by_user_id' => $request->user()->id,
            'generated_at' => now(),
        ]);

        return response()->json([
            'report' => $reportData,
            'report_id' => $report->id,
        ]);
    }

    public function viewReport(Request $request, QaEvaluationForm $form, QaEvaluationReport $report): View
    {
        return view('qa.course-evaluations.report-view', [
            'form' => $form,
            'report' => $report,
        ]);
    }

    // API endpoints for drag-drop reordering
    public function reorderSections(Request $request, QaEvaluationForm $form): JsonResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $validated = $request->validate([
            'section_ids' => 'required|array',
            'section_ids.*' => 'integer|exists:qa_evaluation_sections,id',
        ]);

        foreach ($validated['section_ids'] as $index => $sectionId) {
            QaEvaluationSection::where('id', $sectionId)
                ->where('form_id', $form->id)
                ->update(['sort_order' => $index + 1]);
        }

        return response()->json(['success' => true]);
    }

    public function reorderQuestions(Request $request, QaEvaluationForm $form, QaEvaluationSection $section): JsonResponse
    {
        abort_unless($form->canEditQuestions(), 422, 'Questions cannot be changed after responses have been recorded. Existing responses are preserved.');

        $validated = $request->validate([
            'question_ids' => 'required|array',
            'question_ids.*' => 'integer|exists:qa_evaluation_questions,id',
        ]);

        foreach ($validated['question_ids'] as $index => $questionId) {
            QaEvaluationQuestion::where('id', $questionId)
                ->where('section_id', $section->id)
                ->update(['sort_order' => $index + 1]);
        }

        return response()->json(['success' => true]);
    }

    private function getQuestionTypes(): array
    {
        return [
            'picker' => 'Single Choice (Radio Buttons)',
            'dropdown' => 'Dropdown Select',
            'short_answer' => 'Short Text Answer',
            'long_answer' => 'Long Text Answer (Paragraph)',
            'grid' => 'Grid / Matrix (Rows x Columns)',
            'scale' => 'Rating Scale (e.g., 1-5)',
            'yes_no' => 'Yes / No',
            'checkbox' => 'Multiple Choice (Checkboxes)',
            'file_upload' => 'File Upload',
        ];
    }
}
