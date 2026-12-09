<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationStatusRequest extends FormRequest
{
    /**
     * The job owner may change a status that has not been withdrawn.
     */
    public function authorize(): bool
    {
        $application = $this->route('application');
        $user = $this->user();

        return $user instanceof User
            && $application instanceof Application
            && $user->can('update', $application);
    }

    /**
     * @return array<string, list<string|\Illuminate\Contracts\Validation\Rule|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
        ];
    }
}
