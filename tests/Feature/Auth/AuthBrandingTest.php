<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('auth pages show the talentconnect logo and brand colours', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('--color-navy: #1E2A4A;')
        ->toContain('--color-teal: #14B8A6;');

    $logo = asset('images/talentconnect-logo.svg');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee($logo, false)
        ->assertSee('class="dark"', false)
        ->assertSee('dark:bg-navy', false)
        ->assertSee('var(--color-teal)', false)
        ->assertDontSee('Sign in with a passkey')
        ->assertDontSee('register-job-board.svg', false)
        ->assertSee('Email address');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee($logo, false)
        ->assertSee('dark:bg-navy', false)
        ->assertSee('register-job-board.svg', false)
        ->assertSee('md:grid-cols-2', false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee($logo, false);

    $this->get(route('password.reset', 'token'))
        ->assertOk()
        ->assertSee($logo, false);

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($logo, false);

    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee($logo, false)
        ->assertDontSee('Confirm with passkey')
        ->assertSee('Password');

    if (! Features::enabled(Features::twoFactorAuthentication())) {
        return;
    }

    auth()->logout();

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee($logo, false);
});
