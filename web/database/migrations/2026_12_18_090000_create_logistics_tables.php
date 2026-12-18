<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number', 32)->unique();
            $table->string('make', 120);
            $table->string('model', 120);
            $table->string('color', 80)->nullable();
            $table->unsignedSmallInteger('year_manufactured')->nullable();
            $table->string('status', 32)->default('available');
            $table->foreignId('assigned_driver_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('logistics_vehicle_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('logistics_vehicles')->cascadeOnDelete();
            $table->string('attachment_type', 32);
            $table->string('file_path', 500);
            $table->string('label', 200)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('logistics_trip_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requesting_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('logistics_vehicles')->nullOnDelete();
            $table->foreignId('driver_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('origin', 500);
            $table->string('destination', 500);
            $table->text('purpose');
            $table->unsignedInteger('estimated_minutes')->nullable();
            $table->dateTime('preferred_departure_at')->nullable();
            $table->string('status', 40)->default('pending_admin');
            $table->foreignId('admin_reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('admin_reviewed_at')->nullable();
            $table->text('admin_rejection_reason')->nullable();
            $table->foreignId('driver_reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('driver_reviewed_at')->nullable();
            $table->text('driver_rejection_reason')->nullable();
            $table->timestamp('trip_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_trip_requests');
        Schema::dropIfExists('logistics_vehicle_attachments');
        Schema::dropIfExists('logistics_vehicles');
    }
};