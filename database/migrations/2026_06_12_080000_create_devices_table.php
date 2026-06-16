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
        // If the devices table does not exist, create it with the required columns.
        if (! Schema::hasTable('devices')) {
            Schema::create('devices', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->string('name')->nullable();
                $table->string('token')->unique();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
            return;
        }

        // Table exists – add missing columns only if they are not present.
        Schema::table('devices', function (Blueprint $table) {
            if (! Schema::hasColumn('devices', 'uuid')) {
                $table->string('uuid')->unique()->after('id');
            }
            if (! Schema::hasColumn('devices', 'name')) {
                $table->string('name')->nullable()->after('uuid');
            }
            if (! Schema::hasColumn('devices', 'token')) {
                $table->string('token')->unique()->after('name');
            }
            if (! Schema::hasColumn('devices', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('token');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If the table was created by this migration, drop it.
        if (Schema::hasTable('devices')) {
            // Determine if the table only contains the columns we added.
            // For safety, we will just drop the columns we added if the table still exists.
            Schema::table('devices', function (Blueprint $table) {
                if (Schema::hasColumn('devices', 'uuid')) {
                    $table->dropColumn('uuid');
                }
                if (Schema::hasColumn('devices', 'name')) {
                    $table->dropColumn('name');
                }
                if (Schema::hasColumn('devices', 'token')) {
                    $table->dropColumn('token');
                }
                if (Schema::hasColumn('devices', 'last_seen_at')) {
                    $table->dropColumn('last_seen_at');
                }
            });
        }
    }
};
