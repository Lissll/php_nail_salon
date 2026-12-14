<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use SoftDeletes;

    use Notifiable;

    const ROLE_ADMIN = 'admin';
    const ROLE_MANAGER = 'manager';
    const ROLE_MASTER = 'master';
    const ROLE_CLIENT = 'client';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'specialization',
        'experience_years',
        'bio',
        'education',
        'achievements',
        'work_style',
        'services_description',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roleRecord()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function appointmentsAsMaster()
    {
        return $this->hasMany(Appointment::class, 'master_id');
    }

    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isManager()
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isMaster()
    {
        return $this->role === self::ROLE_MASTER;
    }

    public function isClient()
    {
        return $this->role === self::ROLE_CLIENT;
    }
}