<?php

namespace App\Models\Qa\CourseEvaluation;

use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaEvaluationSubmission extends Model
{
    protected $table = 'qa_evaluation_submissions';

    protected $fillable = [
        'form_id',
        'assignment_id',
        'student_id',
        'unit_id',
        'semester_id',
        'staff_id',
        'status',
        'responses',
        'computed_scores',
        'overall_rating',
        'started_at',
        'submitted_at',
    ];

    protected $casts = [
        'responses' => 'array',
        'computed_scores' => 'array',
        'overall_rating' => 'decimal:2',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationForm::class, 'form_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationAssignment::class, 'assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function questionResponses(): HasMany
    {
        return $this->hasMany(QaEvaluationQuestionResponse::class, 'submission_id');
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function getCompletionPercentage(): float
    {
        $totalQuestions = $this->form->getTotalQuestionsCount();
        if ($totalQuestions === 0) {
            return 100.0;
        }

        $answeredQuestions = $this->questionResponses()->count();
        return round(($answeredQuestions / $totalQuestions) * 100, 2);
    }
}
