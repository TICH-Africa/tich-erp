<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->json('image_paths')->nullable()->after('description');
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->json('image_paths')->nullable()->after('item_name');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('image_paths');
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('image_paths');
        });
    }
};