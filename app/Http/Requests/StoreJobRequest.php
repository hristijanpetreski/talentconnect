<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\JobValidationRules;
use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobRequest extends FormRequest
{
    use JobValidationRules;

    /**
     * Employers may post jobs. Anyone else is rejected.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Job::class);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return $this->jobRules();
    }
}
