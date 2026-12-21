<?php

namespace App\Policies;

use App\Models\LabValueGroup;
use App\Models\User;

/** Lab values are reference content kept with the textbook: the same permission edits them. */
class LabValueGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.textbooks.manage');
    }

    public function view(User $user, LabValueGroup $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, LabValueGroup $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, LabValueGroup $record): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }
}
