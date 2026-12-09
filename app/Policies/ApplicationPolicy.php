<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /**
     * The employer who owns the job, or the candidate who applied, may see it.
     */
    public function view(User $user, Application $application): bool
    {
        if ($user->id === $application->user_id) {
            return true;
        }

        $application->loadMissing('job');

        return $user->isEmployer() && $user->id === $application->job->user_id;
    }

    /**
     * The employer who owns the job may change the status, unless it was withdrawn.
     */
    public function update(User $user, Application $application): bool
    {
        if ($application->isWithdrawn()) {
            return false;
        }

        $application->loadMissing('job');

        return $user->isEmployer() && $user->id === $application->job->user_id;
    }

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
