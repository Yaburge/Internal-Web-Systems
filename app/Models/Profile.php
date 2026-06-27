<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'profile';

    protected $fillable = [
        'fullname',
        'position',
        'department',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the profile has all required fields filled.
     */
    public function isComplete(): bool
    {
        return !empty($this->fullname)
            && !empty($this->position)
            && !empty($this->department);
    }
}