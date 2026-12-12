<?php

use App\Models\Job;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * The branded error page for this response.
 */
function assertBrandedErrorPage(TestResponse $response, string $code, string $message): void
{
    $response
        ->assertSee($code)
        ->assertSee($message)
        ->assertSee(asset('images/talentconnect-logo.svg'), false)
        ->assertSee(route('home'), false)
        ->assertSee('Back home')
        ->assertSee('bg-navy', false)
        ->assertSee('var(--color-teal)', false);
}

test('a cross-role visit renders the branded forbidden page', function () {
    $candidate = User::factory()->candidate()->create();
    $employer = User::factory()->employer()->create();

    assertBrandedErrorPage(
        $this->actingAs($candidate)->get(route('employer.dashboard'))->assertForbidden(),
        '403',
        'You do not have access to this page.',
    );

    assertBrandedErrorPage(
        $this->actingAs($employer)->get(route('candidate.dashboard'))->assertForbidden(),
        '403',
        'You do not have access to this page.',
    );
});

test('a failed policy renders the branded forbidden page', function () {
    $owner = User::factory()->employer()->create();
    $other = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create();

    assertBrandedErrorPage(
        $this->actingAs($other)->get(route('employer.jobs.edit', $job))->assertForbidden(),
        '403',
        'You do not have access to this page.',
    );
});

test('a closed or archived job renders the branded not found page', function () {
    $closed = Job::factory()->closed()->create();
    $archived = Job::factory()->archived()->create();

    assertBrandedErrorPage(
        $this->get(route('jobs.show', $closed))->assertNotFound(),
        '404',
        'We could not find that page.',
    );

    assertBrandedErrorPage(
        $this->get(route('jobs.show', $archived))->assertNotFound(),
        '404',
        'We could not find that page.',
    );
});

test('an unknown url renders the branded not found page', function () {
    assertBrandedErrorPage(
        $this->get('/not-a-real-page')->assertNotFound(),
        '404',
        'We could not find that page.',
    );
});

test('the home page keeps a single log in and register, and jobs use the app header', function () {
    $logo = asset('images/talentconnect-logo.svg');

    $home = $this->get(route('home'))->assertOk()->assertSee($logo, false);
    $jobs = $this->get(route('jobs.index'))->assertOk()->assertSee($logo, false);

    expect(substr_count($home->getContent(), 'Log in'))->toBe(1)
        ->and(substr_count($home->getContent(), 'Register'))->toBe(1)
        ->and(substr_count($jobs->getContent(), 'Log in'))->toBe(1)
        ->and($jobs->getContent())->toContain('data-flux-main-inset')
        ->and($jobs->getContent())->toContain(route('login'))
        ->and($jobs->getContent())->toContain(route('register'))
        ->and($jobs->getContent())->not->toContain('Log out')
        ->and($jobs->getContent())->not->toContain(route('dashboard'));
});
