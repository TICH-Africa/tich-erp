<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // QA Evaluation Forms (like Google Forms)
        if (!Schema::hasTable('qa_evaluation_forms')) {
            Schema::create('qa_evaluation_forms', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('status', 20)->default('draft'); // draft, published, closed
                $table->unsignedBigInteger('semester_id')->nullable()->index();
                $table->unsignedBigInteger('created_by_user_id')->nullable();
                $table->unsignedBigInteger('published_by_user_id')->nullable();
                $table->string('publisher_name', 200)->nullable();
                $table->timestamp('published_at')->nullable();
                $table->dateTime('opens_at')->nullable();
                $table->dateTime('closes_at')->nullable();
                $table->boolean('is_anonymous')->default(true);
                $table->boolean('allow_multiple_submissions')->default(false);
                $table->json('settings')->nullable(); // additional settings
                $table->timestamps();

                $table->foreign('semester_id')->references('id')->on('semesters')->nullOnDelete();
                $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete();
                $table->foreign('published_by_user_id')->references('id')->on('users')->nullOnDelete();
                $table->index(['status', 'semester_id']);
            });
        }

        // QA Evaluation Sections (like sections in Google Forms)
        if (!Schema::hasTable('qa_evaluation_sections')) {
            Schema::create('qa_evaluation_sections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('form_id');
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->boolean('is_required')->default(false);
                $table->timestamps();

                $table->foreign('form_id')->references('id')->on('qa_evaluation_forms')->cascadeOnDelete();
                $table->index(['form_id', 'sort_order']);
            });
        }

        // QA Evaluation Questions
        if (!Schema::hasTable('qa_evaluation_questions')) {
            Schema::create('qa_evaluation_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('section_id');
                $table->string('type', 50); // picker, short_answer, long_answer, grid, scale, yes_no, checkbox, dropdown
                $table->text('question_text');
                $table->text('help_text')->nullable();
                $table->json('options')->nullable(); // for picker, dropdown, checkbox, grid rows/columns
                $table->json('validation')->nullable(); // required, min/max length, regex, etc.
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->boolean('is_required')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('section_id')->references('id')->on('qa_evaluation_sections')->cascadeOnDelete();
                $table->index(['section_id', 'sort_order']);
            });
        }

        // QA Evaluation Assignments - which form is assigned to which unit/lecturer
        if (!Schema::hasTable('qa_evaluation_assignments')) {
            Schema::create('qa_evaluation_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('form_id');
                $table->unsignedBigInteger('unit_id');
                $table->unsignedBigInteger('staff_id')->nullable(); // specific lecturer, null for all lecturers in unit
                $table->unsignedBigInteger('semester_id');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('form_id')->references('id')->on('qa_evaluation_forms')->cascadeOnDelete();
                $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
                $table->foreign('staff_id')->references('id')->on('staff')->nullOnDelete();
                $table->foreign('semester_id')->references('id')->on('semesters')->cascadeOnDelete();
                $table->unique(['form_id', 'unit_id', 'staff_id', 'semester_id'], 'qa_eval_assignment_unique');
                $table->index(['unit_id', 'semester_id', 'is_active']);
            });
        }

        // QA Evaluation Submissions (student submissions)
        if (!Schema::hasTable('qa_evaluation_submissions')) {
            Schema::create('qa_evaluation_submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('form_id');
                $table->unsignedBigInteger('assignment_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('unit_id');
                $table->unsignedBigInteger('semester_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable(); // which lecturer was evaluated
                $table->string('status', 20)->default('in_progress'); // in_progress, submitted
                $table->json('responses')->nullable(); // keyed by question_id
                $table->json('computed_scores')->nullable(); // auto-computed scores per section/question
                $table->decimal('overall_rating', 4, 2)->nullable(); // auto-computed overall rating
                $table->timestamp('started_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();

                $table->foreign('form_id')->references('id')->on('qa_evaluation_forms')->cascadeOnDelete();
                $table->foreign('assignment_id')->references('id')->on('qa_evaluation_assignments')->cascadeOnDelete();
                $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
                $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
                $table->foreign('semester_id')->references('id')->on('semesters')->nullOnDelete();
                $table->foreign('staff_id')->references('id')->on('staff')->nullOnDelete();
                $table->unique(['assignment_id', 'student_id'], 'qa_eval_submission_unique');
                $table->index(['form_id', 'student_id']);
                $table->index(['unit_id', 'semester_id']);
            });
        }

        // QA Evaluation Question Responses (detailed responses for reporting)
        if (!Schema::hasTable('qa_evaluation_question_responses')) {
            Schema::create('qa_evaluation_question_responses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('question_id');
                $table->text('answer_text')->nullable(); // for short/long answer
                $table->json('answer_value')->nullable(); // for picker, scale, grid, checkbox, dropdown
                $table->decimal('score', 6, 2)->nullable(); // computed score for this question
                $table->timestamps();

                $table->foreign('submission_id')->references('id')->on('qa_evaluation_submissions')->cascadeOnDelete();
                $table->foreign('question_id')->references('id')->on('qa_evaluation_questions')->cascadeOnDelete();
                $table->unique(['submission_id', 'question_id'], 'qa_eval_question_response_unique');
            });
        }

        // QA Evaluation Reports (generated reports)
        if (!Schema::hasTable('qa_evaluation_reports')) {
            Schema::create('qa_evaluation_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('form_id');
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->unsignedBigInteger('semester_id');
                $table->string('report_type', 50); // summary, detailed, lecturer, unit, institutional
                $table->json('report_data')->nullable(); // aggregated data
                $table->json('charts_data')->nullable(); // data for charts
                $table->unsignedBigInteger('generated_by_user_id')->nullable();
                $table->timestamp('generated_at')->nullable();
                $table->timestamps();

                $table->foreign('form_id')->references('id')->on('qa_evaluation_forms')->cascadeOnDelete();
                $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
                $table->foreign('staff_id')->references('id')->on('staff')->nullOnDelete();
                $table->foreign('semester_id')->references('id')->on('semesters')->cascadeOnDelete();
                $table->foreign('generated_by_user_id')->references('id')->on('users')->nullOnDelete();
                $table->index(['form_id', 'report_type', 'semester_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_evaluation_reports');
        Schema::dropIfExists('qa_evaluation_question_responses');
        Schema::dropIfExists('qa_evaluation_submissions');
        Schema::dropIfExists('qa_evaluation_assignments');
        Schema::dropIfExists('qa_evaluation_questions');
        Schema::dropIfExists('qa_evaluation_sections');
        Schema::dropIfExists('qa_evaluation_forms');
    }
};
