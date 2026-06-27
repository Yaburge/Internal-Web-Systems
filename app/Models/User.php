<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    // Role IDs
    const ROLE_SUPER_ADMIN   = 1;
    const ROLE_ADMIN         = 2;
    const ROLE_USER          = 3;
    const ROLE_IT_PERSONNEL  = 4;
    const ROLE_EVENT_MANAGER = 5;

    // Account status
    const STATUS_ACTIVE   = 1;
    const STATUS_BLOCKED  = 0;
    const STATUS_ARCHIVED = 2;

    protected $fillable = ['username', 'password', 'status', 'usertype_id', 'created_by', 'emergency_pin'];
    protected $hidden   = ['password', 'remember_token'];

    public function profile()  { return $this->hasOne(Profile::class); }
    public function usertype() { return $this->belongsTo(UserType::class); }

    public function isSuperAdmin()   { return $this->usertype_id === self::ROLE_SUPER_ADMIN; }
    public function isAdmin()        { return $this->usertype_id === self::ROLE_ADMIN; }
    public function isUser()         { return $this->usertype_id === self::ROLE_USER; }
    public function isITPersonnel()  { return $this->usertype_id === self::ROLE_IT_PERSONNEL; }
    public function isEventManager() { return $this->usertype_id === self::ROLE_EVENT_MANAGER; }
    public function isActive()       { return $this->status === self::STATUS_ACTIVE; }
    public function isBlocked()      { return $this->status === self::STATUS_BLOCKED; }
    public function isArchived()     { return $this->status === self::STATUS_ARCHIVED; }
    public function canManage()      { return in_array($this->usertype_id, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN]); }

    /** Full name from profile, fallback to username. */
    public function getDisplayNameAttribute(): string
    {
        return $this->profile->fullname ?? $this->username;
    }
}
