<?php

namespace App\Models\Qa\CourseEvaluation;

use App\Models\Qa\CourseEvaluation\QaEvaluationQuestion;
use App\Models\Qa\CourseEvaluation\QaEvaluationSubmission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaEvaluationQuestionResponse extends Model
{
    protected $table = 'qa_evaluation_question_responses';

    protected $fillable = [
        'submission_id',
        'question_id',
        'answer_text',
        'answer_value',
        'score',
    ];

    protected $casts = [
        'answer_value' => 'array',
        'score' => 'decimal:2',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationSubmission::class, 'submission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QaEvaluationQuestion::class, 'question_id');
    }

    public function getAnswerForDisplay(): mixed
    {
        $question = $this->question;

        if (!$question) {
            return $this->answer_text ?? $this->answer_value;
        }

        switch ($question->type) {
            case QaEvaluationQuestion::TYPE_SHORT_ANSWER:
            case QaEvaluationQuestion::TYPE_LONG_ANSWER:
                return $this->answer_text;

            case QaEvaluationQuestion::TYPE_PICKER:
            case QaEvaluationQuestion::TYPE_DROPDOWN:
                $options = $question->getOptions();
                $selectedId = $this->answer_value['option_id'] ?? null;
                if ($selectedId !== null) {
                    foreach ($options as $option) {
                        if (($option['id'] ?? $option['value'] ?? null) == $selectedId) {
                            return $option['label'] ?? $option['text'] ?? $selectedId;
                        }
                    }
                }
                return $this->answer_text;

            case QaEvaluationQuestion::TYPE_YES_NO:
                return $this->answer_value['value'] ?? ($this->answer_text ? 'Yes' : 'No');

            case QaEvaluationQuestion::TYPE_SCALE:
                return $this->answer_value['value'] ?? $this->answer_text;

            case QaEvaluationQuestion::TYPE_GRID:
                return $this->answer_value;

            case QaEvaluationQuestion::TYPE_CHECKBOX:
                return $this->answer_value['selected'] ?? [];

            default:
                return $this->answer_text ?? $this->answer_value;
        }
    }
}