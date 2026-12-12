<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('Hiring')
        ->assertSee('Looking for a job')
        ->assertSee('name="role"', false)
        ->assertSee('value="candidate" selected', false)
        ->assertDontSee('value="employer" selected', false)
        ->assertSee('<select', false)
        ->assertSee('name="company_name"', false)
        ->assertSee('x-show', false)
        ->assertSee('x-cloak', false)
        ->assertSee('images/register-job-board.svg', false)
        ->assertSee('hidden md:flex', false);
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => Role::Candidate->value,
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Candidate)
        ->and($user->company_name)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('registering as an employer stores the role and company name', function () {
    $this->post(route('register.store'), [
        'name' => 'Elena Kostova',
        'email' => 'elena@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => Role::Employer->value,
        'company_name' => '  Horizon Labs  ',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'elena@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Employer)
        ->and($user->company_name)->toBe('Horizon Labs');
});

test('an employer may register without a company name', function () {
    $this->post(route('register.store'), [
        'name' => 'Elena Kostova',
        'email' => 'elena@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => Role::Employer->value,
        'company_name' => '   ',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'elena@example.com')->firstOrFail()->company_name)->toBeNull();
});

test('a company name submitted for a candidate is not stored', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivana Trajkovska',
        'email' => 'ivana@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => Role::Candidate->value,
        'company_name' => 'Should Not Stick',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'ivana@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Candidate)
        ->and($user->company_name)->toBeNull();
});

test('role is required to register', function () {
    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('role');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('role must be employer or candidate', function () {
    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertSessionHasErrors('role');

    $this->assertGuest();
});

test('company name cannot be longer than 255 characters', function () {
    $this->post(route('register.store'), [
        'name' => 'Elena Kostova',
        'email' => 'elena@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => Role::Employer->value,
        'company_name' => str_repeat('a', 256),
    ])->assertSessionHasErrors('company_name');

    $this->assertGuest();
});
