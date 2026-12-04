<?php

namespace Tests\Unit\Academics;

use App\Models\ObjectiveQuestion;
use App\Services\AuditService;
use App\Services\ContinuousAssessmentService;
use App\Services\ObjectiveAutoGradingService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class ObjectiveAutoGradingServiceTest extends TestCase
{
    public function test_point_form_answers_earn_proportional_credit_for_each_exact_point(): void
    {
        $question = new ObjectiveQuestion([
            'question_type' => 'short_answer',
            'correct_answer' => "First point\nSecond point\nThird point",
            'points' => 6,
        ]);
        $question->id = 12;

        $service = $this->gradingService();
        $result = $service->gradeSubmission(
            new Collection([$question]),
            [12 => "- first point\n2. Second point\nThird idea related"],
            6,
            12,
        );

        $this->assertSame(4.0, $service->pointsAwarded(
            $question,
            "- first point\n2. Second point\nThird idea related",
        ));
        $this->assertSame(8.0, $result['score_obtained']);
        $this->assertSame(66.67, $result['percentage_score']);
        $this->assertSame(0, $result['correct_count']);
    }

    public function test_numbered_and_bulleted_exact_points_match_without_duplicate_credit(): void
    {
        $question = new ObjectiveQuestion([
            'id' => 8,
            'question_type' => 'long_answer',
            'correct_answer' => "Point one\nPoint two",
            'points' => 4,
        ]);

        $service = $this->gradingService();

        $this->assertSame(4.0, $service->pointsAwarded(
            $question,
            "* POINT ONE.\n2) Point two.\n- Point one",
        ));
        $this->assertTrue($service->answersMatch($question, "Point one\nPoint two"));
    }

    public function test_written_points_are_matched_inside_prose_without_point_form(): void
    {
        $question = new ObjectiveQuestion([
            'question_type' => 'essay',
            'correct_answer' => "The incubation period is seven days\nThe infection spreads through contaminated water",
            'points' => 4,
        ]);

        $this->assertSame(
            4.0,
            $this->gradingService()->pointsAwarded(
                $question,
                'The incubation period is seven days, and the infection spreads through contaminated water.',
            ),
        );
    }

    public function test_written_answer_points_allow_formatting_differences_but_require_whole_phrases(): void
    {
        $question = new ObjectiveQuestion([
            'question_type' => 'short_answer',
            'correct_answer' => "Wash hands\nClean water",
            'points' => 6,
        ]);

        $this->assertSame(
            3.0,
            $this->gradingService()->pointsAwarded(
                $question,
                'Wash hands carefully. Clean waterways should be used safely.',
            ),
        );
    }

    public function test_related_but_nonmatching_wording_does_not_receive_automatic_credit(): void
    {
        $question = new ObjectiveQuestion([
            'question_type' => 'essay',
            'correct_answer' => 'Public health',
            'points' => 2,
        ]);

        $this->assertSame(
            0.0,
            $this->gradingService()->pointsAwarded($question, 'Community wellbeing'),
        );
    }

    public function test_manual_marks_override_written_answer_matching_without_changing_objective_marks(): void
    {
        $shortAnswer = new ObjectiveQuestion([
            'question_type' => 'short_answer',
            'correct_answer' => 'The expected explanation',
            'points' => 4,
        ]);
        $shortAnswer->id = 12;

        $mcq = new ObjectiveQuestion([
            'question_type' => 'mcq',
            'correct_answer' => 'A',
            'points' => 6,
        ]);
        $mcq->id = 13;

        $result = $this->gradingService()->gradeSubmission(
            new Collection([$shortAnswer, $mcq]),
            [12 => 'A correct explanation with different wording', 13 => 'A'],
            10,
            20,
            [12 => 3],
        );

        $this->assertSame(18.0, $result['score_obtained']);
        $this->assertSame(90.0, $result['percentage_score']);
    }

    public function test_manual_zero_mark_is_not_replaced_by_automatic_written_answer_score(): void
    {
        $question = new ObjectiveQuestion([
            'question_type' => 'long_answer',
            'correct_answer' => 'Exact answer',
            'points' => 5,
        ]);
        $question->id = 7;

        $result = $this->gradingService()->gradeSubmission(
            new Collection([$question]),
            [7 => 'Exact answer'],
            5,
            5,
            [7 => 0],
        );

        $this->assertSame(0.0, $result['score_obtained']);
    }

    private function gradingService(): ObjectiveAutoGradingService
    {
        return new ObjectiveAutoGradingService(
            $this->createMock(ContinuousAssessmentService::class),
            $this->createMock(AuditService::class),
        );
    }
}
