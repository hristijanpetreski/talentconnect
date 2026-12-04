<?php

namespace App\Http\Requests;

use App\Models\Job;
use App\Models\User;
use App\Rules\JobAcceptsApplications;
use App\Rules\StoredOnPrivateDisk;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    /**
     * Only a candidate may apply. The route is also limited to that role.
     *
     * A missing CV, a second application, and a closed job fail validation.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isCandidate();
    }

    /**
     * The job and the CV come from the server, not from the posted form.
     */
    protected function prepareForValidation(): void
    {
        $job = $this->route('job');
        $user = $this->user();
        $coverLetter = $this->input('cover_letter');

        $this->merge([
            'job_id' => $job instanceof Job ? $job->getKey() : null,
            'cv' => $user instanceof User ? $user->cv?->path : null,
        ]);

        if (is_string($coverLetter)) {
            $coverLetter = trim($coverLetter);

            $this->merge([
                'cover_letter' => $coverLetter === '' ? null : $coverLetter,
            ]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        $job = $this->route('job');
        $user = $this->user();
        $userId = $user instanceof User ? $user->id : 0;

        $jobRules = ['bail', 'required', 'integer'];

        if ($job instanceof Job) {
            $jobRules[] = new JobAcceptsApplications($job);
        }

        $jobRules[] = Rule::unique('applications', 'job_id')->where(
            function (Builder $query) use ($userId): void {
                $query->where('user_id', $userId);
            },
        );

        return [
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'job_id' => $jobRules,
            'cv' => ['bail', 'required', 'string', new StoredOnPrivateDisk],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover_letter.max' => __('The cover letter must not be longer than 5000 characters.'),
            'job_id.required' => __('This job is not accepting applications.'),
            'job_id.unique' => __('You have already applied for this job.'),
            'cv.required' => __('Upload a CV on your profile before you apply.'),
        ];
    }
}
