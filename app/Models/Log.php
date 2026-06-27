<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Log extends Model
{
    protected $table = 'logs';

    protected $fillable = [
        'user_id',
        'ip_address',
        'user_agent',
        'action',
    ];

    public static function record(string $action): void
    {
        $req = request();
        static::create([
            'user_id'    => Auth::id(),
            'ip_address' => $req->ip(),
            'user_agent' => substr($req->userAgent() ?? '', 0, 200),
            'action'     => $action,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}