<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Preferences extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'study_preferences';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [

        'id',
        'user_id',
        'preferred_study_hours_per_day',
        'preferred_start_time',
        'break_duration_minutes',
        'status',
        'jenis',
        'keterangan',
        'created_at',
        'updated_at',
        'preferred_end_time',
        'max_study_session_hours',
        'days_off',

    ];

}
