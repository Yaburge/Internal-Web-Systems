<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    // Only usertype_id = 1 (admin) can create, edit, delete
    public function modify(User $user, Event $event): bool
    {
        return $user->usertype_id === 1;
    }

    public function create(User $user): bool
    {
        return $user->usertype_id === 1;
    }
}