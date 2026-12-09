<?php

use App\Enums\Role;
use App\Models\Cv;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Test@Example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toEqual('test@example.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Taken@Example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['email']);
});

test('the profile form cannot change role or company name', function () {
    $user = User::factory()->employer()->create([
        'company_name' => 'Horizon Labs',
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Elena Kostova')
        ->set('email', $user->email)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Elena Kostova')
        ->and($user->role)->toBe(Role::Employer)
        ->and($user->company_name)->toBe('Horizon Labs');

    expect(fn () => $user->fill([
        'role' => Role::Candidate->value,
        'company_name' => 'Other Co',
        'name' => 'Changed Again',
    ]))->toThrow(MassAssignmentException::class);

    $user->refresh();

    expect($user->role)->toBe(Role::Employer)
        ->and($user->company_name)->toBe('Horizon Labs')
        ->and($user->name)->toBe('Elena Kostova');
});

test('a candidate can save a phone number and a preferred category', function () {
    $user = User::factory()->candidate()->create([
        'company_name' => 'Not Editable',
        'phone' => null,
        'preferred_category' => null,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Ivana Trajkovska')
        ->set('email', 'Ivana@Example.com')
        ->set('phone', '  +389 70 100 001  ')
        ->set('preferred_category', 'Design')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Ivana Trajkovska')
        ->and($user->email)->toBe('ivana@example.com')
        ->and($user->phone)->toBe('+389 70 100 001')
        ->and($user->preferred_category)->toBe('Design')
        ->and($user->role)->toBe(Role::Candidate)
        ->and($user->company_name)->toBe('Not Editable')
        ->and($user->email_verified_at)->toBeNull();
});

test('phone and preferred category are optional and can be cleared', function () {
    $user = User::factory()->candidate()->create([
        'phone' => '+389 70 100 001',
        'preferred_category' => 'IT',
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->assertSet('phone', '+389 70 100 001')
        ->assertSet('preferred_category', 'IT')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('phone', '   ')
        ->set('preferred_category', '')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->phone)->toBeNull()
        ->and($user->preferred_category)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull();
});

test('an invalid preferred category is rejected', function () {
    $user = User::factory()->candidate()->create([
        'name' => 'Ivana Trajkovska',
        'phone' => null,
        'preferred_category' => null,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Changed Name')
        ->set('email', $user->email)
        ->set('phone', '+389 70 111 222')
        ->set('preferred_category', 'Healthcare')
        ->call('updateProfileInformation')
        ->assertHasErrors(['preferred_category']);

    $user->refresh();

    expect($user->name)->toBe('Ivana Trajkovska')
        ->and($user->phone)->toBeNull()
        ->and($user->preferred_category)->toBeNull()
        ->and($user->role)->toBe(Role::Candidate);
});

test('candidates see phone, preferred category, and cv upload', function () {
    $user = User::factory()->candidate()->create([
        'phone' => '+389 70 100 001',
        'preferred_category' => 'Marketing',
    ]);

    Cv::factory()->for($user, 'candidate')->create([
        'original_name' => 'Ivana-CV.pdf',
    ]);

    $this->actingAs($user);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('wire:model="phone"', false)
        ->assertSee('wire:model="preferred_category"', false)
        ->assertSee('value="IT"', false)
        ->assertSee('value="Marketing"', false)
        ->assertSee('data-test="cv-upload"', false)
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('/profile/cv', false)
        ->assertSee('name="cv"', false)
        ->assertSee('Ivana-CV.pdf')
        ->assertSee('Replace')
        ->assertSee('+389 70 100 001');
});

test('employers do not see or store candidate profile fields', function () {
    $user = User::factory()->employer()->create([
        'company_name' => 'Horizon Labs',
        'phone' => null,
        'preferred_category' => null,
    ]);

    $this->actingAs($user);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('wire:model="phone"', false)
        ->assertDontSee('wire:model="preferred_category"', false)
        ->assertDontSee('data-test="cv-upload"', false)
        ->assertDontSee('name="cv"', false)
        ->assertDontSee('/profile/cv', false)
        ->assertDontSee('Preferred category')
        ->assertDontSee('Upload CV')
        ->assertDontSee('Replace');

    Livewire::test('pages::settings.profile')
        ->set('name', 'Elena Kostova')
        ->set('email', $user->email)
        ->set('phone', '+389 70 999 999')
        ->set('preferred_category', 'IT')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Elena Kostova')
        ->and($user->phone)->toBeNull()
        ->and($user->preferred_category)->toBeNull()
        ->and($user->role)->toBe(Role::Employer)
        ->and($user->company_name)->toBe('Horizon Labs')
        ->and(Cv::query()->count())->toBe(0);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
