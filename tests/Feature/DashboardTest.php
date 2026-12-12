<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('candidate.dashboard'))->assertRedirect(route('login'));
    $this->get(route('employer.dashboard'))->assertRedirect(route('login'));
});

test('the role dispatcher sends each verified user to their own dashboard', function () {
    $candidate = User::factory()->candidate()->create();
    $employer = User::factory()->employer()->create();

    $this->actingAs($candidate)
        ->get(route('dashboard'))
        ->assertRedirectToRoute('candidate.dashboard');

    $this->actingAs($employer)
        ->get(route('dashboard'))
        ->assertRedirectToRoute('employer.dashboard');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirectToRoute('candidate.dashboard');
});

test('a verified employer login is redirected to the employer dashboard', function () {
    $employer = User::factory()->employer()->create();

    $this->post(route('login.store'), [
        'email' => $employer->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('dashboard'))->assertRedirectToRoute('employer.dashboard');
});

test('verified users skip the email verification screen', function () {
    $candidate = User::factory()->create();
    $employer = User::factory()->employer()->create();

    $dashboard = $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('Candidate dashboard')
        ->assertSee('Applications')
        ->assertSee('data-test="application-count">0<', false)
        ->assertSee('Recent applications')
        ->assertSee('You have not applied yet.')
        ->assertSee('Suggested jobs')
        ->assertSee('No open jobs to suggest.')
        ->assertDontSee('Coming soon.')
        ->assertSee('Dashboard')
        ->assertSee('Jobs')
        ->assertSee('My applications')
        ->assertSee(route('applications.mine'), false)
        ->assertSee(route('profile.edit'), false)
        ->assertSee('Log out')
        ->assertDontSee('Post a job')
        ->assertSee('/jobs', false);

    expect(substr_count($dashboard->getContent(), 'Settings'))->toBe(1);

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Employer dashboard')
        ->assertSee('Post a job')
        ->assertSee('Open jobs')
        ->assertDontSee('My applications')
        ->assertDontSee('Coming soon.');
});

test('after email verification the user is sent to their role dashboard', function () {
    $user = User::factory()->unverified()->employer()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    Event::assertDispatched(Verified::class);

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertRedirectToRoute('employer.dashboard');

    $candidate = User::factory()->unverified()->candidate()->create();

    $candidateUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $candidate->id, 'hash' => sha1($candidate->email)],
    );

    $this->actingAs($candidate)
        ->get($candidateUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    $this->actingAs($candidate->fresh())
        ->get(route('dashboard'))
        ->assertRedirectToRoute('candidate.dashboard');
});

test('an unverified user cannot reach product pages', function () {
    $candidate = User::factory()->unverified()->create();
    $employer = User::factory()->unverified()->employer()->create();

    $this->actingAs($candidate)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($candidate)
        ->get(route('employer.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('hitting the other role dashboard returns forbidden', function () {
    $candidate = User::factory()->create();
    $employer = User::factory()->employer()->create();

    $this->actingAs($candidate)
        ->get(route('employer.dashboard'))
        ->assertForbidden();

    $this->actingAs($employer)
        ->get(route('candidate.dashboard'))
        ->assertForbidden();
});
