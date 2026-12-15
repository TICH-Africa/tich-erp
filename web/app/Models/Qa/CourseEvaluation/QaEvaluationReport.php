<?php

namespace App\Models\Qa\CourseEvaluation;

use App\Models\Semester;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaEvaluationReport extends Model
{
    protected $table = 'qa_evaluation_reports';

    public const TYPE_SUMMARY = 'summary';
    public const TYPE_DETAILED = 'detailed';
    public const TYPE_LECTURER = 'lecturer';
    public const TYPE_UNIT = 'unit';
    public const TYPE_INSTITUTIONAL = 'institutional';

    protected $fillable = [
        'form_id',
        'unit_id',
        'staff_id',
        'semester_id',
        'report_type',
        'report_data',
        'charts_data',
        'generated_by_user_id',
        'generated_at',
    ];

    protected $casts = [
        'report_data' => 'array',
        'charts_data' => 'array',
        'generated_at' => 'datetime',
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

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_user_id');
    }
}