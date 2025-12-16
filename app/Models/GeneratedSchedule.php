<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedSchedule extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'generated_schedules';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'schedule_id',
        'date',
        'start_time',
        'end_time',
        'activity_type',
        'title',
        'course_id',
        'task_id',
        'notes',
        'is_completed',
        'is_manual',
        'is_manual_adjustment',
        'adjusted_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_completed' => 'boolean',
        'is_manual' => 'boolean',
        'is_manual_adjustment' => 'boolean',
        'adjusted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the schedule.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the course for the schedule.
     */
    public function course()
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    /**
     * Get the task for the schedule.
     */
    public function task()
    {
        return $this->belongsTo(Tasks::class, 'task_id');
    }
}

