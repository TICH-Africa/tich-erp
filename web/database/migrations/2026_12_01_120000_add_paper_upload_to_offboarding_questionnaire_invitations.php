<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offboarding_questionnaire_invitations', function (Blueprint $table) {
            if (! Schema::hasColumn('offboarding_questionnaire_invitations', 'submission_channel')) {
                $table->string('submission_channel', 16)->nullable()->after('status');
            }
            if (! Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_file_path')) {
                $table->string('paper_file_path', 500)->nullable()->after('hr_acknowledged_at');
            }
            if (! Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_file_original_name')) {
                $table->string('paper_file_original_name', 255)->nullable()->after('paper_file_path');
            }
            if (! Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_upload_notes')) {
                $table->text('paper_upload_notes')->nullable()->after('paper_file_original_name');
            }
            if (! Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_uploaded_by_user_id')) {
                $table->unsignedBigInteger('paper_uploaded_by_user_id')->nullable()->after('paper_upload_notes');
            }
        });

        if (Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_uploaded_by_user_id')) {
            try {
                DB::statement(
                    'ALTER TABLE `offboarding_questionnaire_invitations` '.
                    'ADD CONSTRAINT `ob_q_inv_paper_uploader_fk` '.
                    'FOREIGN KEY (`paper_uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
                );
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                if (! str_contains($msg, 'Duplicate key name')
                    && ! str_contains($msg, 'already exists')
                    && ! str_contains($msg, 'errno: 121')) {
                    throw $e;
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_uploaded_by_user_id')) {
            try {
                DB::statement(
                    'ALTER TABLE `offboarding_questionnaire_invitations` DROP FOREIGN KEY `ob_q_inv_paper_uploader_fk`'
                );
            } catch (\Throwable) {
                // FK may already be absent
            }
        }

        Schema::table('offboarding_questionnaire_invitations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_uploaded_by_user_id') ? 'paper_uploaded_by_user_id' : null,
                Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_upload_notes') ? 'paper_upload_notes' : null,
                Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_file_original_name') ? 'paper_file_original_name' : null,
                Schema::hasColumn('offboarding_questionnaire_invitations', 'paper_file_path') ? 'paper_file_path' : null,
                Schema::hasColumn('offboarding_questionnaire_invitations', 'submission_channel') ? 'submission_channel' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};