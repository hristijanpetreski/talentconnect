<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

class StoredOnPrivateDisk implements ValidationRule
{
    /**
     * The value is a path that must already exist on the private disk.
     *
     * The `local` disk is rooted at storage/app/private.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || ! Storage::disk('local')->exists($value)) {
            $fail(__('Upload a CV on your profile before you apply.'));
        }
    }
}
