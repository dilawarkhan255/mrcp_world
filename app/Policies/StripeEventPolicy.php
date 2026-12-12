<?php

namespace App\Policies;

use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;

/**
 * The Stripe webhook log: billing staff read it; only admins delete rows (old
 * tests or noise). Nobody creates or edits a row: the webhook writes them.
 */
class StripeEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', Subscription::class);
    }

    public function view(User $user, StripeEvent $event): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, StripeEvent $event): bool
    {
        return false;
    }

    public function delete(User $user, StripeEvent $event): bool
    {
        return $user->hasRole('admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
