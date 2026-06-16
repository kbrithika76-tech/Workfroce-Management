<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_sessions', function (Blueprint $table) {

            if (!Schema::hasColumn('device_sessions', 'username')) {
                $table->string('username')->nullable()->after('device_id');
            }

            if (!Schema::hasColumn('device_sessions', 'total_work_minutes')) {
                $table->integer('total_work_minutes')->default(0)->after('session_duration');
            }
        });

        Schema::table('device_events', function (Blueprint $table) {

            if (!Schema::hasColumn('device_events', 'event_time')) {
                $table->timestamp('event_time')->nullable()->after('payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('device_sessions', function (Blueprint $table) {

            if (Schema::hasColumn('device_sessions', 'username')) {
                $table->dropColumn('username');
            }

            if (Schema::hasColumn('device_sessions', 'total_work_minutes')) {
                $table->dropColumn('total_work_minutes');
            }
        });

        Schema::table('device_events', function (Blueprint $table) {

            if (Schema::hasColumn('device_events', 'event_time')) {
                $table->dropColumn('event_time');
            }
        });
    }
};