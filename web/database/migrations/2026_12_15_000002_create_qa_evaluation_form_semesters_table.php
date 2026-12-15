<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('qa_evaluation_form_semesters')) {
            Schema::create('qa_evaluation_form_semesters', function (Blueprint $table) {
                $table->unsignedBigInteger('form_id');
                $table->unsignedBigInteger('semester_id');
                $table->primary(['form_id', 'semester_id'], 'qa_eval_form_semester_primary');
                $table->index('semester_id', 'qa_eval_form_semester_semester_index');
                $table->foreign('form_id', 'qa_eval_form_semester_form_foreign')
                    ->references('id')->on('qa_evaluation_forms')->cascadeOnDelete();
                $table->foreign('semester_id', 'qa_eval_form_semester_semester_foreign')
                    ->references('id')->on('semesters')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('qa_evaluation_forms') && Schema::hasColumn('qa_evaluation_forms', 'semester_id')) {
            DB::table('qa_evaluation_forms')
                ->whereNotNull('semester_id')
                ->orderBy('id')
                ->chunkById(500, function ($forms) {
                    $rows = $forms->map(fn ($form) => [
                        'form_id' => $form->id,
                        'semester_id' => $form->semester_id,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('qa_evaluation_form_semesters')->insertOrIgnore($rows);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_evaluation_form_semesters');
    }
};
