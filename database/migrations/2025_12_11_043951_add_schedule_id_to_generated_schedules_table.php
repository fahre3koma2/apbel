<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddScheduleIdToGeneratedSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('generated_schedules', function (Blueprint $table) {
            $table->string('schedule_id')->nullable()->after('user_id');
            $table->index('schedule_id');
            $table->index(['user_id', 'schedule_id']);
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
            $table->dropIndex(['user_id', 'schedule_id']);
            $table->dropIndex(['schedule_id']);
            $table->dropColumn('schedule_id');
        });
    }
}
