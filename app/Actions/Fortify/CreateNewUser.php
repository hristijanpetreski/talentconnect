<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * Role and company name are written here, and nowhere else. Company name
     * is optional for employers and is never stored for candidates.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::enum(Role::class)],
            'company_name' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $role = Role::from((string) $validated['role']);

        return User::forceCreate([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'company_name' => $this->companyNameFor($role, $validated['company_name'] ?? null),
        ]);
    }

    /**
     * Keep a trimmed employer company name, or null for everyone else.
     */
    private function companyNameFor(Role $role, mixed $companyName): ?string
    {
        if ($role !== Role::Employer || ! is_string($companyName)) {
            return null;
        }

        $companyName = trim($companyName);

        return $companyName === '' ? null : $companyName;
    }
}
