<?php

namespace App\Rules;

use App\Models\Job;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class JobAcceptsApplications implements ValidationRule
{
    public function __construct(private readonly Job $job) {}

    /**
     * A closed or archived job cannot receive an application.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->job->isOpen()) {
            $fail(__('This job is not accepting applications.'));
        }
    }
}
