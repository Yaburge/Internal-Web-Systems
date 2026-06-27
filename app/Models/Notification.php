<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'link',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create notifications for multiple users at once.
     */
    public static function notifyUsers(array $userIds, string $type, string $title, string $message, ?string $link = null): void
    {
        $now = now();
        $rows = [];
        foreach ($userIds as $uid) {
            $rows[] = [
                'user_id'    => $uid,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'link'       => $link,
                'is_read'    => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (!empty($rows)) {
            static::insert($rows);
        }
    }

    /**
     * Notify all users with a given usertype.
     */
    public static function notifyByRole(array $usertypeIds, string $type, string $title, string $message, ?string $link = null): void
    {
        $userIds = User::whereIn('usertype_id', $usertypeIds)->where('status', 1)->pluck('id')->toArray();
        static::notifyUsers($userIds, $type, $title, $message, $link);
    }

    /**
     * Notify all active users.
     */
    public static function notifyAll(string $type, string $title, string $message, ?string $link = null): void
    {
        $userIds = User::where('status', 1)->pluck('id')->toArray();
        static::notifyUsers($userIds, $type, $title, $message, $link);
    }
}