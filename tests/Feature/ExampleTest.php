<?php

use App\Models\Job;
use App\Models\User;

test('guests see the marketing home', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('A job board for employers and candidates.')
        ->assertSee('For employers: post jobs and review applicants')
        ->assertSee('For candidates: browse jobs and apply with your CV')
        ->assertSee('Browse jobs')
        ->assertSee('Log in')
        ->assertSee('Register')
        ->assertSee(route('jobs.index'), false)
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false)
        ->assertSee(asset('images/talentconnect-logo.svg'), false)
        ->assertSee('bg-navy', false)
        ->assertSee('var(--color-teal)', false)
        ->assertDontSee('Go to dashboard');
});

test('a signed-in user sees go to dashboard instead of log in and register', function () {
    $candidate = User::factory()->candidate()->create();
    $employer = User::factory()->employer()->create();

    $this->actingAs($candidate)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Go to dashboard')
        ->assertSee(route('dashboard'), false)
        ->assertSee('Browse jobs')
        ->assertDontSee('Log in')
        ->assertDontSee('Register');

    $this->actingAs($candidate)
        ->get(route('dashboard'))
        ->assertRedirectToRoute('candidate.dashboard');

    $this->actingAs($employer)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Go to dashboard')
        ->assertSee(route('dashboard'), false)
        ->assertDontSee('Log in')
        ->assertDontSee('Register');

    $this->actingAs($employer)
        ->get(route('dashboard'))
        ->assertRedirectToRoute('employer.dashboard');
});

test('the home page lists the three newest open jobs', function () {
    Job::factory()->create(['title' => 'Oldest open job', 'created_at' => now()->subDays(9)]);
    $newest = collect([1, 2, 3])->map(fn (int $days) => Job::factory()->create([
        'title' => "Open job {$days}",
        'created_at' => now()->subDays($days),
    ]));
    Job::factory()->closed()->create(['title' => 'Closed job']);
    Job::factory()->archived()->create(['title' => 'Archived job']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Open job 1', 'Open job 2', 'Open job 3'])
        ->assertSee(route('jobs.show', $newest->first()), false)
        ->assertSee('See all 4 open jobs')
        ->assertDontSee('Oldest open job')
        ->assertDontSee('Closed job')
        ->assertDontSee('Archived job');
});

test('the home page explains when there are no open jobs', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('No open jobs right now.')
        ->assertDontSee('See all');
});

test('post a job opens registration with the employer role selected', function () {
    $url = route('register', ['role' => 'employer']);

    $this->get(route('home'))->assertSee($url, false);

    $this->get($url)->assertOk()->assertSee("role: 'employer'", false);
    $this->get(route('register', ['role' => 'nonsense']))->assertOk()->assertSee("role: 'candidate'", false);
});
