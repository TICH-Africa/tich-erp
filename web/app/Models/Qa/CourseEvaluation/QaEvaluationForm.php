<?php

namespace App\Models\Qa\CourseEvaluation;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class QaEvaluationForm extends Model
{
    protected $table = 'qa_evaluation_forms';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'title',
        'description',
        'status',
        'semester_id',
        'created_by_user_id',
        'published_by_user_id',
        'publisher_name',
        'published_at',
        'opens_at',
        'closes_at',
        'is_anonymous',
        'allow_multiple_submissions',
        'settings',
    ];

    protected $casts = [
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
        'published_at' => 'datetime',
        'is_anonymous' => 'boolean',
        'allow_multiple_submissions' => 'boolean',
        'settings' => 'array',
    ];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function semesters(): BelongsToMany
    {
        return $this->belongsToMany(
            Semester::class,
            'qa_evaluation_form_semesters',
            'form_id',
            'semester_id'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(QaEvaluationSection::class, 'form_id')->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(QaEvaluationAssignment::class, 'form_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(QaEvaluationSubmission::class, 'form_id');
    }

    public function questions(): HasManyThrough
    {
        return $this->hasManyThrough(
            QaEvaluationQuestion::class,
            QaEvaluationSection::class,
            'form_id',
            'section_id'
        )->orderBy('qa_evaluation_sections.sort_order')
          ->orderBy('qa_evaluation_questions.sort_order');
    }

    public function isOpen(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        $now = now();

        if ($this->opens_at && $this->opens_at > $now) {
            return false;
        }

        if ($this->closes_at && $this->closes_at < $now) {
            return false;
        }

        return true;
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function canEditQuestions(): bool
    {
        return $this->isEditable() && !$this->submissions()->exists();
    }

    public function getTotalQuestionsCount(): int
    {
        return $this->questions()->count();
    }

    public function getRequiredQuestionsCount(): int
    {
        return $this->questions()->where('qa_evaluation_questions.is_required', true)->count();
    }
}
