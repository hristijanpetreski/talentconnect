<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\JobValidationRules;
use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJobRequest extends FormRequest
{
    use JobValidationRules;

    /**
     * The employer may update only their own job.
     */
    public function authorize(): bool
    {
        $job = $this->route('job');
        $user = $this->user();

        return $user instanceof User
            && $job instanceof Job
            && $user->can('edit', $job);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return $this->jobRules();
    }
}
