<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudySession extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'study_sessions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [

        'id',
        'user_id',
        'generated_schedule_id',
        'actual_start_time',
        'actual_end_time',
        'duration_minutes',
        'focus_score',
        'notes',
        'jenis',
        'status',
        'keterangan',
        'created_at',
        'updated_at',


    ];

    protected $casts = [
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'focus_score' => 'float',
        'duration_minutes' => 'integer',
    ];

    /**
     * Get the generated schedule for this study session.
     */
    public function generatedSchedule()
    {
        return $this->belongsTo(GeneratedSchedule::class, 'generated_schedule_id');
    }

    /**
     * Get the user that owns this study session.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
