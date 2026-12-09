<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    /**
     * Keep the error on the row that was submitted.
     *
     * The applicant list renders one form per application. A shared error bag
     * would show this failure on every row.
     */
    protected function failedValidation(Validator $validator): void
    {
        $applicationId = $this->input('application_id');
        $bag = (is_int($applicationId) || (is_string($applicationId) && ctype_digit($applicationId)))
            ? 'application-'.$applicationId
            : 'default';

        throw (new ValidationException($validator))
            ->errorBag($bag)
            ->redirectTo($this->getRedirectUrl());
    }
}
