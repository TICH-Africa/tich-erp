<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'qa_eval_submissions_unit_semester_index';
    private const FOREIGN = 'qa_eval_submissions_semester_id_foreign';

    public function up(): void
    {
        if (!Schema::hasTable('qa_evaluation_submissions')) {
            return;
        }

        if (!Schema::hasColumn('qa_evaluation_submissions', 'semester_id')) {
            Schema::table('qa_evaluation_submissions', function (Blueprint $table) {
                $table->unsignedBigInteger('semester_id')->nullable()->after('unit_id');
                $table->foreign('semester_id', self::FOREIGN)
                    ->references('id')->on('semesters')->nullOnDelete();
            });
        }

        if (!Schema::hasIndex('qa_evaluation_submissions', ['unit_id', 'semester_id'])) {
            Schema::table('qa_evaluation_submissions', function (Blueprint $table) {
                $table->index(['unit_id', 'semester_id'], self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('qa_evaluation_submissions')
            || !Schema::hasColumn('qa_evaluation_submissions', 'semester_id')
            || !Schema::hasIndex('qa_evaluation_submissions', self::FOREIGN)) {
            return;
        }

        Schema::table('qa_evaluation_submissions', function (Blueprint $table) {
            if (Schema::hasIndex('qa_evaluation_submissions', self::INDEX)) {
                $table->dropIndex(self::INDEX);
            }
            $table->dropForeign(self::FOREIGN);
            $table->dropColumn('semester_id');
        });
    }
};
