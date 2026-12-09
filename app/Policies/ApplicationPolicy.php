<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /**
     * The candidate who applied may withdraw, unless the employer has rejected it.
     *
     * An application that is already withdrawn still passes. The action then
     * does nothing and tells the candidate it was already withdrawn.
     */
    public function withdraw(User $user, Application $application): bool
    {
        return $user->isCandidate()
            && $user->id === $application->user_id
            && $application->canBeWithdrawn();
    }
}
