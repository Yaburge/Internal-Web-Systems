<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroupMessage extends Model
{
    use SoftDeletes;

    protected $fillable = ['sender_id', 'body', 'file_name'];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
