<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    const STATUS_PENDING     = 1;
    const STATUS_IN_PROGRESS = 2;
    const STATUS_DONE        = 3;
    const STATUS_ON_HOLD     = 4;

    protected $fillable = [
        'description',
        'status',
        'due_date',
        'due_time',
        'assigned_by',
        'assigned_to',
    ];

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public static function statusLabel(int $status): string
    {
        return match($status) {
            self::STATUS_PENDING     => 'Pending',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_DONE        => 'Done',
            self::STATUS_ON_HOLD     => 'On Hold',
            default                  => 'Unknown',
        };
    }
}
