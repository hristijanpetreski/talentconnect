<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Stringable;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Rules for the candidate settings profile.
     *
     * Phone and preferred category are optional and are saved only by that
     * profile action. Registration keeps using profileRules() and cannot
     * write them. An empty preferred category means no preference.
     *
     * @return array<string, array<int, Stringable|Unique|ValidationRule|array<mixed>|string>>
     */
    protected function candidateProfileRules(?int $userId = null): array
    {
        return [
            ...$this->profileRules($userId),
            'phone' => ['nullable', 'string', 'max:255'],
            'preferred_category' => ['nullable', 'string', Rule::in(['', ...$this->preferredCategories()])],
        ];
    }

    /**
     * Categories a candidate may choose, from config/talentconnect.php.
     *
     * @return list<string>
     */
    protected function preferredCategories(): array
    {
        $categories = config('talentconnect.categories');

        if (! is_array($categories)) {
            return [];
        }

        $names = [];

        foreach ($categories as $category) {
            if (is_string($category) && $category !== '') {
                $names[] = $category;
            }
        }

        return $names;
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
