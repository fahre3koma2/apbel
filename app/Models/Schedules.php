<?php

namespace App\Models;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedules extends Model
{
    use UuidTrait;
    use HasFactory;

    protected $table = 'class_schedules';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [

        'id',
        'course_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room',
        'jenis',
        'status',
        'keterangan',
        'created_at',
        'updated_at',

    ];

    protected $casts = [
        'day_of_week' => 'integer',
    ];

    /**
     * Get the course that owns the schedule.
     */
    public function course()
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    /**
     * Get day name from day number.
     * 1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat, 6=Sabtu, 7=Minggu
     *
     * @return string
     */
    public function getDayNameAttribute()
    {
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return $days[$this->day_of_week] ?? 'Unknown';
    }

    /**
     * Convert day name to day number.
     *
     * @param string $dayName
     * @return int|null
     */
    public static function dayNameToNumber($dayName)
    {
        $days = [
            'Senin' => 1,
            'Selasa' => 2,
            'Rabu' => 3,
            'Kamis' => 4,
            'Jumat' => 5,
            'Sabtu' => 6,
            'Minggu' => 7,
        ];

        return $days[$dayName] ?? null;
    }
}
