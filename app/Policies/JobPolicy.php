<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    /**
     * An employer may look at only their own job in the employer tools.
     *
     * The public board does not use this ability.
     */
    public function view(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * Any employer may post a job. Candidates may not.
     */
    public function create(User $user): bool
    {
        return $user->isEmployer();
    }

    /**
     * An employer may edit only their own job.
     */
    public function edit(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * An employer may close only their own job.
     */
    public function close(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * An employer may reopen only their own job.
     */
    public function reopen(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * An employer may archive only their own job.
     */
    public function archive(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * An employer may restore only their own job.
     */
    public function restore(User $user, Job $job): bool
    {
        return $this->owns($user, $job);
    }

    /**
     * The job belongs to this employer.
     */
    private function owns(User $user, Job $job): bool
    {
        return $user->isEmployer() && $user->id === $job->user_id;
    }
}
