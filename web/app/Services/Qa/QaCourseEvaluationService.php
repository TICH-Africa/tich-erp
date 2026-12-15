<?php

namespace App\Services\Qa;

use App\Models\Qa\CourseEvaluation\QaEvaluationAssignment;
use App\Models\Qa\CourseEvaluation\QaEvaluationForm;
use App\Models\Qa\CourseEvaluation\QaEvaluationQuestion;
use App\Models\Qa\CourseEvaluation\QaEvaluationQuestionResponse;
use App\Models\Qa\CourseEvaluation\QaEvaluationReport;
use App\Models\Qa\CourseEvaluation\QaEvaluationSection;
use App\Models\Qa\CourseEvaluation\QaEvaluationSubmission;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitAllocation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QaCourseEvaluationService
{
    public function computeSubmissionScores(QaEvaluationSubmission $submission): array
    {
        $form = $submission->form()->with(['sections.questions'])->first();
        if (!$form) {
            return ['computed_scores' => [], 'overall_rating' => null];
        }

        $sectionScores = [];
        $totalScore = 0;
        $totalMaxScore = 0;

        foreach ($form->sections as $section) {
            $sectionScore = 0;
            $sectionMaxScore = 0;
            $questionScores = [];

            foreach ($section->questions as $question) {
                $response = $submission->questionResponses()
                    ->where('question_id', $question->id)
                    ->first();

                if (!$response) {
                    continue;
                }

                $score = $this->computeQuestionScore($question, $response);
                $maxScore = $question->getMaxScore();

                $questionScores[$question->id] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'type' => $question->type,
                    'score' => $score,
                    'max_score' => $maxScore,
                    'percentage' => $maxScore ? round(($score / $maxScore) * 100, 2) : null,
                ];

                if ($maxScore !== null) {
                    $sectionScore += $score;
                    $sectionMaxScore += $maxScore;
                }
            }

            $sectionPercentage = $sectionMaxScore > 0
                ? round(($sectionScore / $sectionMaxScore) * 100, 2)
                : null;

            $sectionScores[$section->id] = [
                'section_id' => $section->id,
                'section_title' => $section->title,
                'score' => $sectionScore,
                'max_score' => $sectionMaxScore,
                'percentage' => $sectionPercentage,
                'questions' => $questionScores,
            ];

            if ($sectionMaxScore > 0) {
                $totalScore += $sectionScore;
                $totalMaxScore += $sectionMaxScore;
            }
        }

        $overallRating = $totalMaxScore > 0
            ? round(($totalScore / $totalMaxScore) * 100, 2)
            : null;

        return [
            'computed_scores' => $sectionScores,
            'overall_rating' => $overallRating,
        ];
    }

    private function computeQuestionScore(QaEvaluationQuestion $question, QaEvaluationQuestionResponse $response): float
    {
        switch ($question->type) {
            case QaEvaluationQuestion::TYPE_SCALE:
                return (float) ($response->answer_value['value'] ?? $response->answer_text ?? 0);

            case QaEvaluationQuestion::TYPE_YES_NO:
                return ($response->answer_value['value'] ?? $response->answer_text) === 'Yes' ? 1 : 0;

            case QaEvaluationQuestion::TYPE_PICKER:
            case QaEvaluationQuestion::TYPE_DROPDOWN:
                $options = $question->getOptions();
                $selectedId = $response->answer_value['option_id'] ?? null;
                if ($selectedId !== null) {
                    foreach ($options as $index => $option) {
                        if (($option['id'] ?? $option['value'] ?? $index) == $selectedId) {
                            return (float) ($option['score'] ?? ($index + 1));
                        }
                    }
                }
                return 0;

            case QaEvaluationQuestion::TYPE_GRID:
                $answerValue = $response->answer_value;
                if (!is_array($answerValue)) {
                    return 0;
                }
                $totalScore = 0;
                foreach ($answerValue as $rowId => $colId) {
                    $columns = $question->getGridColumns();
                    foreach ($columns as $column) {
                        if (($column['id'] ?? $column['value'] ?? null) == $colId) {
                            $totalScore += (float) ($column['score'] ?? 1);
                            break;
                        }
                    }
                }
                return $totalScore;

            case QaEvaluationQuestion::TYPE_CHECKBOX:
                $selected = $response->answer_value['selected'] ?? [];
                return count($selected);

            default:
                return 0;
        }
    }

    public function generateReport(
        QaEvaluationForm $form,
        ?Unit $unit = null,
        ?Staff $staff = null,
        ?Semester $semester = null,
        string $reportType = QaEvaluationReport::TYPE_SUMMARY
    ): array {
        $query = QaEvaluationSubmission::query()
            ->where('form_id', $form->id)
            ->where('status', 'submitted')
            ->with(['student', 'unit', 'staff', 'questionResponses.question']);

        if ($unit) {
            $query->where('unit_id', $unit->id);
        }

        if ($staff) {
            $query->where('staff_id', $staff->id);
        }

        if ($semester) {
            $query->whereHas('assignment', function ($q) use ($semester) {
                $q->where('semester_id', $semester->id);
            });
        }

        $submissions = $query->get();

        if ($submissions->isEmpty()) {
            return [
                'total_submissions' => 0,
                'sections' => [],
                'questions' => [],
                'charts' => [],
            ];
        }

        // Compute aggregated scores
        $sectionAggregates = [];
        $questionAggregates = [];

        foreach ($form->sections()->with('questions')->get() as $section) {
            $sectionScores = [];
            $sectionMaxScore = 0;

            foreach ($section->questions as $question) {
                $questionScores = [];
                $totalScore = 0;
                $count = 0;

                foreach ($submissions as $submission) {
                    $response = $submission->questionResponses()
                        ->where('question_id', $question->id)
                        ->first();

                    if ($response) {
                        $score = $this->computeQuestionScore($question, $response);
                        $questionScores[] = $score;
                        $totalScore += $score;
                        $count++;
                    }
                }

                $maxScore = $question->getMaxScore();
                $avgScore = $count > 0 ? $totalScore / $count : 0;
                $avgPercentage = $maxScore ? round(($avgScore / $maxScore) * 100, 2) : null;

                $questionAggregates[$question->id] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'type' => $question->type,
                    'responses_count' => $count,
                    'avg_score' => round($avgScore, 2),
                    'max_score' => $maxScore,
                    'avg_percentage' => $avgPercentage,
                    'distribution' => $this->getScoreDistribution($question, $questionScores, $maxScore),
                ];

                if ($maxScore !== null) {
                    $sectionScores[] = $avgPercentage;
                    $sectionMaxScore += $maxScore;
                }
            }

            $sectionAvg = !empty($sectionScores)
                ? round(array_sum($sectionScores) / count($sectionScores), 2)
                : null;

            $sectionAggregates[$section->id] = [
                'section_id' => $section->id,
                'section_title' => $section->title,
                'avg_percentage' => $sectionAvg,
                'questions_count' => $section->questions->count(),
            ];
        }

        // Overall rating
        $overallRatings = $submissions->pluck('overall_rating')->filter()->values();
        $overallAvg = $overallRatings->isNotEmpty()
            ? round($overallRatings->avg(), 2)
            : null;

        // Charts data
        $charts = [
            'overall_rating_distribution' => $this->getRatingDistribution($overallRatings->all()),
            'section_averages' => collect($sectionAggregates)
                ->mapWithKeys(fn ($s, $k) => [$s['section_title'] => $s['avg_percentage']])
                ->toArray(),
            'submissions_over_time' => $this->getSubmissionsOverTime($submissions),
            'question_type_breakdown' => $this->getQuestionTypeBreakdown($questionAggregates),
        ];

        return [
            'form_title' => $form->title,
            'form_id' => $form->id,
            'unit' => $unit ? ['id' => $unit->id, 'code' => $unit->unit_code, 'name' => $unit->unit_name] : null,
            'staff' => $staff ? ['id' => $staff->id, 'name' => $staff->fullName()] : null,
            'semester' => $semester ? ['id' => $semester->id, 'label' => $semester->semester_label] : null,
            'report_type' => $reportType,
            'generated_at' => now()->toIso8601String(),
            'total_submissions' => $submissions->count(),
            'overall_rating' => $overallAvg,
            'sections' => array_values($sectionAggregates),
            'questions' => array_values($questionAggregates),
            'charts' => $charts,
        ];
    }

    private function getScoreDistribution(QaEvaluationQuestion $question, array $scores, ?float $maxScore): array
    {
        if ($maxScore === null || empty($scores)) {
            return [];
        }

        $distribution = [];
        for ($i = 1; $i <= $maxScore; $i++) {
            $distribution[$i] = 0;
        }

        foreach ($scores as $score) {
            $rounded = round($score);
            if (isset($distribution[$rounded])) {
                $distribution[$rounded]++;
            }
        }

        return $distribution;
    }

    private function getRatingDistribution(array $ratings): array
    {
        $distribution = [];
        for ($i = 0; $i <= 100; $i += 10) {
            $distribution[$i . '-' . ($i + 10)] = 0;
        }

        foreach ($ratings as $rating) {
            $bucket = floor($rating / 10) * 10;
            $key = $bucket . '-' . ($bucket + 10);
            if (isset($distribution[$key])) {
                $distribution[$key]++;
            }
        }

        return $distribution;
    }

    private function getSubmissionsOverTime(Collection $submissions): array
    {
        $byDate = $submissions
            ->groupBy(fn ($s) => $s->submitted_at?->format('Y-m-d'))
            ->map(fn ($group) => $group->count())
            ->sortKeys()
            ->toArray();

        return $byDate;
    }

    private function getQuestionTypeBreakdown(array $questionAggregates): array
    {
        $breakdown = [];
        foreach ($questionAggregates as $q) {
            $type = $q['type'];
            if (!isset($breakdown[$type])) {
                $breakdown[$type] = ['count' => 0, 'avg_percentage' => 0, 'total' => 0];
            }
            $breakdown[$type]['count']++;
            $breakdown[$type]['total'] += $q['avg_percentage'] ?? 0;
        }

        foreach ($breakdown as $type => &$data) {
            $data['avg_percentage'] = $data['count'] > 0
                ? round($data['total'] / $data['count'], 2)
                : 0;
        }

        return $breakdown;
    }

    public function getStudentAvailableForms(Student $student): Collection
    {
        $registeredPairs = $this->getStudentRegisteredUnitSemesterPairs($student);
        if ($registeredPairs->isEmpty()) {
            return collect();
        }

        // Also backfill assignments for forms that were already published before
        // automatic unit assignment was introduced.
        $semesterIds = $registeredPairs->pluck('semester_id')->unique()->values();
        QaEvaluationForm::query()
            ->where(function ($query) use ($semesterIds) {
                $query->whereIn('semester_id', $semesterIds)
                    ->orWhereHas('semesters', fn ($semesterQuery) => $semesterQuery->whereIn('semesters.id', $semesterIds));
            })
            ->where('status', QaEvaluationForm::STATUS_PUBLISHED)
            ->get()
            ->each(fn (QaEvaluationForm $form) => $this->ensureAutomaticAssignments($form));

        $assignments = QaEvaluationAssignment::query()
            ->where('is_active', true)
            ->where(function ($query) use ($registeredPairs) {
                foreach ($registeredPairs as $pair) {
                    $query->orWhere(function ($matchingPair) use ($pair) {
                        $matchingPair->where('unit_id', $pair->unit_id)
                            ->where('semester_id', $pair->semester_id);
                    });
                }
            })
            ->whereHas('form', function ($query) {
                $query->where('status', QaEvaluationForm::STATUS_PUBLISHED)
                    ->where(function ($q) {
                        $q->whereNull('opens_at')
                            ->orWhere('opens_at', '<=', now());
                    })
                    ->where(function ($q) {
                        $q->whereNull('closes_at')
                            ->orWhere('closes_at', '>=', now());
                    });
            })
            ->with(['form.sections.questions', 'unit', 'staff'])
            ->get();

        $submittedFormIds = QaEvaluationSubmission::query()
            ->where('student_id', $student->id)
            ->where('status', 'submitted')
            ->pluck('form_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $assignments = $assignments->reject(fn ($assignment) =>
            !$assignment->form->allow_multiple_submissions
            && $submittedFormIds->has((int) $assignment->form_id)
        )->values();

        return $assignments->map(function ($assignment) use ($student) {
                $existingSubmission = QaEvaluationSubmission::query()
                    ->where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->first();

                $form = $assignment->form;
                $totalQuestions = $form->getTotalQuestionsCount();
                $requiredQuestions = $form->getRequiredQuestionsCount();

                return [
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
                    'opens_at' => $form->opens_at?->toIso8601String(),
                    'closes_at' => $form->closes_at?->toIso8601String(),
                    'is_anonymous' => $form->is_anonymous,
                    'total_questions' => $totalQuestions,
                    'required_questions' => $requiredQuestions,
                    'existing_submission' => $existingSubmission ? [
                        'id' => $existingSubmission->id,
                        'status' => $existingSubmission->status,
                        'submitted_at' => $existingSubmission->submitted_at?->toIso8601String(),
                        'completion_percentage' => $existingSubmission->getCompletionPercentage(),
                    ] : null,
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
                ];
        });
    }

    public function studentHasSubmittedForm(Student $student, QaEvaluationForm $form): bool
    {
        return !$form->allow_multiple_submissions
            && QaEvaluationSubmission::query()
                ->where('form_id', $form->id)
                ->where('student_id', $student->id)
                ->where('status', 'submitted')
                ->exists();
    }

    /** Create assignments for every selected semester and its registered units. */
    public function ensureAutomaticAssignments(QaEvaluationForm $form): int
    {
        $semesterIds = $form->semesters()->pluck('semesters.id')->map(fn ($id) => (int) $id);
        if ($semesterIds->isEmpty() && $form->semester_id) {
            $semesterIds->push((int) $form->semester_id);
        }

        if ($semesterIds->isEmpty()) {
            return 0;
        }

        $created = 0;
        foreach ($semesterIds->unique() as $semesterId) {
            $unitIds = DB::table('registered_units as ru')
                ->join('student_semester_registrations as ssr', 'ssr.id', '=', 'ru.semester_registration_id')
                ->where('ssr.semester_id', $semesterId)
                ->whereNotIn('ssr.status', ['cancelled', 'withdrawn', 'dropped', 'rejected', 'inactive'])
                ->distinct()
                ->pluck('ru.unit_id');

            if ($unitIds->isEmpty()) {
                continue;
            }

            $lecturersByUnit = UnitAllocation::query()
                ->where('semester_id', $semesterId)
                ->whereIn('unit_id', $unitIds)
                ->where('is_active', true)
                ->where('status', UnitAllocation::STATUS_APPROVED)
                ->get(['unit_id', 'staff_id'])
                ->groupBy('unit_id');

            foreach ($unitIds as $unitId) {
                $staffIds = $lecturersByUnit->get($unitId, collect())
                    ->pluck('staff_id')->filter()->unique()->values();
                $staffIds = $staffIds->isEmpty() ? collect([null]) : $staffIds;

                foreach ($staffIds as $staffId) {
                    $assignment = QaEvaluationAssignment::query()->updateOrCreate(
                        [
                            'form_id' => $form->id,
                            'unit_id' => $unitId,
                            'staff_id' => $staffId,
                            'semester_id' => $semesterId,
                        ],
                        ['is_active' => true]
                    );
                    if ($assignment->wasRecentlyCreated) {
                        $created++;
                    }
                }

                // Retire an older generic assignment when lecturer-specific ones
                // exist, preserving any existing submission history.
                if ($lecturersByUnit->has($unitId) && $lecturersByUnit->get($unitId)->isNotEmpty()) {
                    QaEvaluationAssignment::query()
                        ->where('form_id', $form->id)
                        ->where('unit_id', $unitId)
                        ->where('semester_id', $semesterId)
                        ->whereNull('staff_id')
                        ->where('is_active', true)
                        ->update(['is_active' => false]);
                }
            }
        }

        return $created;
    }

    /** Registered unit and semester pairs for matching QA assignments. */
    public function getStudentRegisteredUnitSemesterPairs(Student $student): Collection
    {
        return DB::table('registered_units as ru')
            ->join('student_semester_registrations as ssr', 'ssr.id', '=', 'ru.semester_registration_id')
            ->where('ssr.student_id', $student->id)
            ->whereNotIn('ssr.status', ['cancelled', 'withdrawn', 'dropped', 'rejected', 'inactive'])
            ->select('ru.unit_id', 'ssr.semester_id')
            ->distinct()
            ->get();
    }

    /** Unit IDs recorded through the student's semester registrations. */
    public function getStudentRegisteredUnitIds(Student $student): array
    {
        return DB::table('registered_units as ru')
            ->join('student_semester_registrations as ssr', 'ssr.id', '=', 'ru.semester_registration_id')
            ->where('ssr.student_id', $student->id)
            ->whereNotIn('ssr.status', ['cancelled', 'withdrawn', 'dropped', 'rejected', 'inactive'])
            ->distinct()
            ->pluck('ru.unit_id')
            ->map(fn ($unitId) => (int) $unitId)
            ->all();
    }
}
