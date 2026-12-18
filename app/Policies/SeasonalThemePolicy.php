<?php

namespace App\Policies;

use App\Models\SeasonalTheme;
use App\Models\User;

class SeasonalThemePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('system.settings.manage');
    }

    public function view(User $user, SeasonalTheme $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SeasonalTheme $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, SeasonalTheme $record): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }
}
