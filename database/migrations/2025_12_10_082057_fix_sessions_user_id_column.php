<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class FixSessionsUserIdColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check if using PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Drop foreign key constraint if exists
            Schema::table('sessions', function (Blueprint $table) {
                // Try to drop foreign key if exists
                try {
                    DB::statement('ALTER TABLE sessions DROP CONSTRAINT IF EXISTS sessions_user_id_foreign');
                } catch (\Exception $e) {
                    // Ignore if constraint doesn't exist
                }
            });

            // Change user_id column to bigInteger nullable
            Schema::table('sessions', function (Blueprint $table) {
                // Drop the column first
                $table->dropColumn('user_id');
            });

            // Re-add user_id as UUID nullable (to match users.id)
            Schema::table('sessions', function (Blueprint $table) {
                $table->uuid('user_id')->nullable()->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        } else {
            // For MySQL/MariaDB, just ensure nullable
            Schema::table('sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Revert to original foreignId
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('sessions', function (Blueprint $table) {
                try {
                    DB::statement('ALTER TABLE sessions DROP CONSTRAINT IF EXISTS sessions_user_id_foreign');
                } catch (\Exception $e) {
                    // Ignore
                }
                $table->dropColumn('user_id');
            });

            Schema::table('sessions', function (Blueprint $table) {
                $table->uuid('user_id')->nullable()->index();
            });
        }
    }
}
