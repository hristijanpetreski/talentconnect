<?php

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
