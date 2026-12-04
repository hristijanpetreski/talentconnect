<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCvRequest extends FormRequest
{
    /**
     * Only a candidate may store a CV. The route is also limited to that role.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isCandidate();
    }

    /**
     * PDF only, at most 5 MB. `max` is kilobytes, so 5120 is 5 MB.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'cv' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cv.required' => __('Choose a PDF file to upload.'),
            'cv.file' => __('The CV must be a PDF.'),
            'cv.mimes' => __('The CV must be a PDF.'),
            'cv.max' => __('The CV must not be larger than 5 MB.'),
        ];
    }
}
