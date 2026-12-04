<?php

use App\Concerns\ProfileValidationRules;
use App\Models\Cv;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $preferred_category = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->name = $user->name;
        $this->email = $user->email;

        if ($user->isCandidate()) {
            $this->phone = $user->phone ?? '';
            $this->preferred_category = $user->preferred_category ?? '';
        }
    }

    /**
     * Update the profile information for the currently authenticated user.
     *
     * Role and company name are never written here. Phone and preferred
     * category are written only for a candidate, and only after validation.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        if ($user->isCandidate()) {
            $this->phone = trim($this->phone);
            $this->preferred_category = trim($this->preferred_category);
        }

        $validated = $this->validate(
            $user->isCandidate()
                ? $this->candidateProfileRules($user->id)
                : $this->profileRules($user->id),
        );

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($user->isCandidate()) {
            $attributes['phone'] = $this->emptyToNull($validated['phone'] ?? null);
            $attributes['preferred_category'] = $this->emptyToNull($validated['preferred_category'] ?? null);
        }

        $user->fill($attributes);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }

    #[Computed]
    public function isCandidate(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isCandidate();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function categories(): array
    {
        return $this->preferredCategories();
    }

    #[Computed]
    public function currentCv(): ?Cv
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isCandidate()) {
            return null;
        }

        return $user->cv;
    }

    private function emptyToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            @if ($this->isCandidate)
                <flux:input
                    wire:model="phone"
                    :label="__('Phone')"
                    type="tel"
                    autocomplete="tel"
                    data-test="profile-phone"
                />

                <flux:select wire:model="preferred_category" :label="__('Preferred category')" data-test="profile-preferred-category">
                    <option value="">{{ __('No preference') }}</option>
                    @foreach ($this->categories as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </flux:select>
            @endif

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>
            </div>
        </form>

        @if ($this->isCandidate)
            <flux:separator class="my-6" />

            <form
                method="POST"
                action="{{ route('cv.store') }}"
                enctype="multipart/form-data"
                class="my-6 w-full space-y-6"
                data-test="cv-upload"
            >
                @csrf

                <div class="space-y-1">
                    <flux:heading size="lg">{{ __('CV') }}</flux:heading>
                    <flux:subheading>{{ __('PDF only, up to 5 MB. A new file replaces the current one.') }}</flux:subheading>
                </div>

                @if (session('cv_status'))
                    <flux:text class="font-medium text-green-600 dark:text-green-400" data-test="cv-status">
                        {{ session('cv_status') }}
                    </flux:text>
                @endif

                @if ($this->currentCv)
                    <p class="text-sm text-zinc-700 dark:text-zinc-200" data-test="cv-filename">
                        {{ __('Current file:') }} {{ $this->currentCv->original_name }}
                    </p>
                @endif

                <flux:input
                    type="file"
                    name="cv"
                    accept="application/pdf,.pdf"
                    :label="__('PDF file')"
                    data-test="cv-file"
                />

                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" data-test="cv-submit">
                        {{ $this->currentCv ? __('Replace') : __('Upload CV') }}
                    </flux:button>
                </div>
            </form>
        @endif

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
