<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offboarding_questionnaire_invitations', function (Blueprint $table): void {
            $table->string('response_source', 32)->default('employee_portal');
            $table->string('offline_document_path')->nullable();
            $table->string('offline_document_name')->nullable();
            $table->string('offline_document_mime', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('offboarding_questionnaire_invitations', function (Blueprint $table): void {
            $table->dropColumn([
                'response_source',
                'offline_document_path',
                'offline_document_name',
                'offline_document_mime',
            ]);
        });
    }
};
