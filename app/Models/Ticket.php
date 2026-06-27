<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    const STATUS_PENDING  = 1;
    const STATUS_RESOLVED = 2;
    const STATUS_ARCHIVED = 3;

    protected $fillable = [
        'subject',
        'ticket_type_id',
        'description',
        'image_filename',
        'ticket_number',
        'status',
        'user_id',
        'assigned_id',
        'assigned_at',
        'resolved_at',
    ];

    protected $casts = [
        'assigned_at'    => 'datetime',
        'resolved_at'    => 'datetime',
        'image_filename' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_id');
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }

    public static function statusLabel(int $status): string
    {
        return match($status) {
            self::STATUS_PENDING  => 'Pending',
            self::STATUS_RESOLVED => 'Resolved',
            self::STATUS_ARCHIVED => 'Archived',
            default               => 'Unknown',
        };
    }
}
