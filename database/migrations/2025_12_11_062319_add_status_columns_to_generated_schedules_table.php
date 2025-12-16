<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusColumnsToGeneratedSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('generated_schedules', function (Blueprint $table) {
            // Add status columns if they don't exist
            if (!Schema::hasColumn('generated_schedules', 'is_completed')) {
                $table->boolean('is_completed')->default(false)->after('notes');
            }
            if (!Schema::hasColumn('generated_schedules', 'is_manual')) {
                $table->boolean('is_manual')->default(false)->after('is_completed');
            }
            if (!Schema::hasColumn('generated_schedules', 'is_manual_adjustment')) {
                $table->boolean('is_manual_adjustment')->default(false)->after('is_manual');
            }
            if (!Schema::hasColumn('generated_schedules', 'adjusted_at')) {
                $table->timestamp('adjusted_at')->nullable()->after('is_manual_adjustment');
            }
            if (!Schema::hasColumn('generated_schedules', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('adjusted_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('generated_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('generated_schedules', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
            if (Schema::hasColumn('generated_schedules', 'adjusted_at')) {
                $table->dropColumn('adjusted_at');
            }
            if (Schema::hasColumn('generated_schedules', 'is_manual_adjustment')) {
                $table->dropColumn('is_manual_adjustment');
            }
            if (Schema::hasColumn('generated_schedules', 'is_manual')) {
                $table->dropColumn('is_manual');
            }
            if (Schema::hasColumn('generated_schedules', 'is_completed')) {
                $table->dropColumn('is_completed');
            }
        });
    }
}
