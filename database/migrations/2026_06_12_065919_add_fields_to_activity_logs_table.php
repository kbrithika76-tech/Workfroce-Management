<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            // Device relation (nullable for testing phase)
            $table->unsignedBigInteger('device_id')->nullable()->after('id');

            // User info
            $table->string('username')->after('device_id');

            // Process tracking
            $table->string('process_name')->after('username');
            $table->string('window_title')->nullable()->after('process_name');
            $table->string('application_name')->nullable()->after('window_title');

            // Optional index for performance
            $table->index('device_id');
            $table->index('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['device_id']);
            $table->dropIndex(['username']);

            $table->dropColumn([
                'device_id',
                'username',
                'process_name',
                'window_title',
                'application_name',
            ]);
        });
    }
};
