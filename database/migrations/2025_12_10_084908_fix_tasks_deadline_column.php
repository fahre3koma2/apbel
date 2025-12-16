<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class FixTasksDeadlineColumn extends Migration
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
            // Step 1: Drop any existing constraints or indexes on deadline column
            Schema::table('tasks', function (Blueprint $table) {
                // Try to drop indexes if they exist
                try {
                    DB::statement('DROP INDEX IF EXISTS tasks_deadline_index');
                } catch (\Exception $e) {
                    // Ignore if index doesn't exist
                }
            });

            // Step 2: Change column to text first (intermediate step)
            DB::statement('ALTER TABLE tasks ALTER COLUMN deadline TYPE text USING deadline::text');

            // Step 3: Change from text to timestamp
            // If the text contains numeric values (Unix timestamp), convert them
            // Otherwise, try to parse as date string
            DB::statement('
                ALTER TABLE tasks
                ALTER COLUMN deadline TYPE timestamp(0) without time zone
                USING CASE
                    WHEN deadline ~ \'^[0-9]+$\' THEN to_timestamp(deadline::numeric)
                    ELSE deadline::timestamp
                END
            ');

            // Step 4: Make nullable (adjust if you need it to be NOT NULL)
            DB::statement('ALTER TABLE tasks ALTER COLUMN deadline DROP NOT NULL');
        } else {
            // For MySQL/MariaDB
            Schema::table('tasks', function (Blueprint $table) {
                $table->timestamp('deadline')->nullable()->change();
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
        // Revert to numeric (not recommended, but included for completeness)
        if (DB::getDriverName() === 'pgsql') {
            // This would convert timestamp to numeric (Unix timestamp)
            // WARNING: This will lose data precision
            DB::statement('ALTER TABLE tasks ALTER COLUMN deadline TYPE numeric USING EXTRACT(EPOCH FROM deadline)');
        } else {
            Schema::table('tasks', function (Blueprint $table) {
                $table->decimal('deadline', 10, 0)->nullable()->change();
            });
        }
    }
}
