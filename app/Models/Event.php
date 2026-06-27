<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    const STATUS_UPCOMING      = 1;
    const STATUS_HAPPENING_NOW = 2;
    const STATUS_DONE          = 3;

    protected $fillable = [
        'title',
        'description',
        'documents',
        'event_date',
        'event_time',
        'end_date',
        'end_time',
        'status',
        'created_by',
        'is_approved',
        'approved_by',
    ];

    protected $casts = [
        'event_date'  => 'date',
        'end_date'    => 'date',
        'documents'   => 'array',
        'is_approved' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Upcoming + Happening Now approved events (shown on dashboard).
     */
    public function scopeActive($query)
    {
        return $query->where('is_approved', true)
                     ->whereIn('status', [self::STATUS_UPCOMING, self::STATUS_HAPPENING_NOW])
                     ->orderBy('event_date')
                     ->orderBy('event_time');
    }

    /**
     * Only approved upcoming events.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('is_approved', true)
                     ->where('status', self::STATUS_UPCOMING)
                     ->orderBy('event_date')
                     ->orderBy('event_time');
    }

    /**
     * Past / Done approved events.
     */
    public function scopePast($query)
    {
        return $query->where('is_approved', true)
                     ->where('status', self::STATUS_DONE)
                     ->orderByDesc('event_date')
                     ->orderByDesc('event_time');
    }

    /** Pending = not yet reviewed by event manager. */
    public function isPending(): bool
    {
        return $this->approved_by === null;
    }

    /** Declined = reviewed but not approved. */
    public function isDeclined(): bool
    {
        return $this->approved_by !== null && !$this->is_approved;
    }

    public function isHappeningNow(): bool
    {
        return $this->status === self::STATUS_HAPPENING_NOW;
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }
}