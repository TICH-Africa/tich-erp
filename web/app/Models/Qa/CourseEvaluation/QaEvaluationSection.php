<?php

namespace App\Models\Qa\CourseEvaluation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaEvaluationSection extends Model
{
    protected $table = 'qa_evaluation_sections';

    protected $fillable = [
        'form_id',
        'title',
        'description',
        'sort_order',
        'is_required',
    ];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationForm::class, 'form_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QaEvaluationQuestion::class, 'section_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public function allQuestions(): HasMany
    {
        return $this->hasMany(QaEvaluationQuestion::class, 'section_id')
            ->orderBy('sort_order');
    }
}