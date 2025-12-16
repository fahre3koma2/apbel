<?php

namespace App\Models;

use App\Lib\Constants;
use App\Models\Admin\Role;

use App\Traits\UuidTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Str;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;
    use UuidTrait;

    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'login_token',
        'password',
        'email_verified_at',
        'is_active',
        'is_unesa',
        'manual_update',
        'jenis',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'profile_photo_url',
    ];

    public function biodata()
    {
        return $this->hasOne(Biodata::class, 'id', 'id')->with('prodi');
    }

    public function rolesCustom()
    {
        return $this->belongsToMany(Role::class, 'model_has_roles', 'model_id', 'role_id');
    }

    /**
     * Get the courses for the user.
     */
    public function courses()
    {
        return $this->hasMany(Courses::class, 'user_id');
    }

    /**
     * Get the tasks for the user.
     */
    public function tasks()
    {
        return $this->hasMany(Tasks::class, 'user_id');
    }

    /**
     * Get the study preferences for the user.
     */
    public function studyPreference()
    {
        return $this->hasOne(StudyPreferences::class, 'user_id');
    }

    public function generateToken() {}

    public static function generateUserToken($id)
    {
        $token = Str::random(60);

        User::query()
            ->where('id', $id)
            ->update([
                'login_token' => $token
            ]);
    }

    public static function getFromLoginToken($email, $token)
    {
        $user = User::query()
            ->where([
                [
                    'email',
                    $email
                ],
                [
                    'login_token',
                    $token
                ]
            ])
            ->first();

        return $user;
    }
}
