<?php

namespace App\Models\Qa\CourseEvaluation;

use App\Models\Semester;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaEvaluationAssignment extends Model
{
    protected $table = 'qa_evaluation_assignments';

    protected $fillable = [
        'form_id',
        'unit_id',
        'staff_id',
        'semester_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationForm::class, 'form_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(QaEvaluationSubmission::class, 'assignment_id');
    }

    public function getSubmissionsCount(): int
    {
        return $this->submissions()->where('status', 'submitted')->count();
    }

    public function getPendingSubmissionsCount(): int
    {
        return $this->submissions()->where('status', 'in_progress')->count();
    }
}