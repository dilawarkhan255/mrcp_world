<?php

namespace App\Policies;

use App\Models\HelpChat;
use App\Models\User;

/** Visitor help chats: read by admins and the staff who answer students; only admins delete them. */
class HelpChatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('community.comments.moderate');
    }

    public function view(User $user, HelpChat $chat): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, HelpChat $chat): bool
    {
        return false;
    }

    public function delete(User $user, HelpChat $chat): bool
    {
        return $user->hasRole('admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
