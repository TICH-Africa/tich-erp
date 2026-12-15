<?php

namespace App\Models\Qa\CourseEvaluation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaEvaluationQuestion extends Model
{
    protected $table = 'qa_evaluation_questions';

    public const TYPE_PICKER = 'picker';           // Single choice from options (radio)
    public const TYPE_DROPDOWN = 'dropdown';       // Single choice from dropdown
    public const TYPE_SHORT_ANSWER = 'short_answer'; // Short text input
    public const TYPE_LONG_ANSWER = 'long_answer';   // Long text input (textarea)
    public const TYPE_GRID = 'grid';               // Grid/Matrix (rows x columns)
    public const TYPE_SCALE = 'scale';             // Rating scale (1-5, 1-10)
    public const TYPE_YES_NO = 'yes_no';           // Yes/No
    public const TYPE_CHECKBOX = 'checkbox';       // Multiple choice
    public const TYPE_FILE_UPLOAD = 'file_upload'; // File upload

    protected $fillable = [
        'section_id',
        'type',
        'question_text',
        'help_text',
        'options',
        'validation',
        'sort_order',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'options' => 'array',
        'validation' => 'array',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationSection::class, 'section_id');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationForm::class, 'form_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QaEvaluationQuestionResponse::class, 'question_id');
    }

    public function getOptions(): array
    {
        return $this->options ?? [];
    }

    public function getGridRows(): array
    {
        return $this->options['rows'] ?? [];
    }

    public function getGridColumns(): array
    {
        return $this->options['columns'] ?? [];
    }

    public function getScaleMin(): int
    {
        return $this->options['min'] ?? 1;
    }

    public function getScaleMax(): int
    {
        return $this->options['max'] ?? 5;
    }

    public function getScaleLabels(): array
    {
        return $this->options['labels'] ?? [];
    }

    public function getValidationRules(): array
    {
        return $this->validation ?? [];
    }

    public function isScorable(): bool
    {
        return in_array($this->type, [
            self::TYPE_PICKER,
            self::TYPE_DROPDOWN,
            self::TYPE_SCALE,
            self::TYPE_YES_NO,
            self::TYPE_GRID,
        ], true);
    }

    public function getMaxScore(): ?float
    {
        if ($this->type === self::TYPE_SCALE) {
            return $this->getScaleMax();
        }

        if ($this->type === self::TYPE_GRID) {
            $columns = $this->getGridColumns();
            $rows = $this->getGridRows();
            if (empty($columns) || empty($rows)) {
                return 0;
            }

            $columnScores = array_map(fn ($column) => (float) ($column['score'] ?? 1), $columns);
            return max($columnScores) * count($rows);
        }

        return null;
    }
}
