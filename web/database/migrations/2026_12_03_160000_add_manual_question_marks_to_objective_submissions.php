<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('objective_submissions', function (Blueprint $table): void {
            $table->json('manual_question_marks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('objective_submissions', function (Blueprint $table): void {
            $table->dropColumn('manual_question_marks');
        });
    }
};
