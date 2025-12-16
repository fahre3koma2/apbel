<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courses extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'courses';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [

        'id',
        'user_id',
        'name',
        'code',
        'color',
        'semester',
        'jenis',
        'status',
        'keterangan',
        'created_at',
        'updated_at',
        'description',
        'credit',

    ];

    /**
     * Get the user that owns the course.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the schedules for the course.
     */
    public function schedules()
    {
        return $this->hasMany(Schedules::class, 'course_id');
    }

    /**
     * Alias for schedules (used in some controllers)
     */
    public function classSchedules()
    {
        return $this->schedules();
    }

    /**
     * Get the tasks for the course.
     */
    public function tasks()
    {
        return $this->hasMany(Tasks::class, 'course_id');
    }
}
