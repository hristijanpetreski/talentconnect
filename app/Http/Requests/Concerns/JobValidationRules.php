<?php

namespace App\Http\Requests\Concerns;

use App\Enums\EmploymentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait JobValidationRules
{
    /**
     * Rules for creating and editing a job.
     *
     * Title is required, max 150. Description is required. Location is required,
     * max 100. Category must be one of the configured values. Employment type
     * must be a valid enum. Salary is optional, max 100.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function jobRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in($this->jobCategories())],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'salary' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Categories a job is allowed to use.
     *
     * @return list<string>
     */
    protected function jobCategories(): array
    {
        $categories = config('talentconnect.categories');

        if (! is_array($categories)) {
            return [];
        }

        $allowed = [];

        foreach ($categories as $category) {
            if (is_string($category)) {
                $allowed[] = $category;
            }
        }

        return $allowed;
    }
}
