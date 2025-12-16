<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tasks extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'tasks';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [

        'id',
        'user_id',
        'course_id',
        'title',
        'description',
        'deadline',
        'estimated_hours',
        'priority',
        'status_tasks',
        'jenis',
        'status',
        'keterangan',
        'created_at',
        'updated_at',

    ];

    protected $casts = [
        'deadline' => 'datetime',
    ];

    /**
     * Get the user that owns the task.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the course for the task.
     */
    public function course()
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }
}
