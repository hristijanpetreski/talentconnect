<?php

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Mail\ApplicationReceived;
use App\Mail\ApplicationShortlisted;
use App\Mail\NewApplicationForJob;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
    $this->seed();
});

test('the seeded demo script can be walked over http', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('For employers: post jobs and review applicants')
        ->assertSee('For candidates: browse jobs and apply with your CV')
        ->assertSee('Log in')
        ->assertSee('Register');

    $elena = User::query()->where('email', 'elena@talentconnect.test')->firstOrFail();
    $ivana = User::query()->where('email', 'ivana@talentconnect.test')->firstOrFail();

    $this->post(route('login.store'), [
        'email' => $elena->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('dashboard'))->assertRedirectToRoute('employer.dashboard');

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Employer dashboard')
        ->assertSee('Backend Developer')
        ->assertSee('Data Analyst');

    $this->post(route('employer.jobs.store'), [
        'title' => 'Demo Support Engineer',
        'description' => 'Help the Horizon Labs team during the demo.',
        'location' => 'Skopje',
        'category' => 'IT',
        'employment_type' => EmploymentType::FullTime->value,
        'salary' => '50.000 MKD',
    ])->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job posted.');

    $job = Job::query()->where('title', 'Demo Support Engineer')->firstOrFail();

    expect($job->views)->toBe(0)
        ->and($job->user_id)->toBe($elena->id);

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Demo Support Engineer')
        ->assertSee('Horizon Labs')
        ->assertSee('Log in to apply');

    expect($job->refresh()->views)->toBe(1);

    $this->get(route('jobs.index', [
        'keyword' => 'Demo Support',
        'category' => 'IT',
    ]))
        ->assertOk()
        ->assertSee('Demo Support Engineer')
        ->assertDontSee('Marketing Coordinator');

    $this->post(route('login.store'), [
        'email' => $ivana->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $dashboard = $this->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('Candidate dashboard')
        ->assertSee('Junior Developer')
        ->assertSee('DevOps Engineer')
        ->assertSee('Frontend Developer');

    expect(substr_count($dashboard->getContent(), 'data-test="suggested-job-'))->toBe(5);

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('data-test="apply-form"', false);

    $this->post(route('applications.store', $job), [
        'cover_letter' => 'I would like to help during the demo.',
    ])->assertRedirect(route('jobs.show', $job))
        ->assertSessionHas('status', 'Application sent.');

    $application = Application::query()
        ->whereBelongsTo($job)
        ->whereBelongsTo($ivana, 'candidate')
        ->firstOrFail();

    Mail::assertSent(ApplicationReceived::class, $ivana->email);
    Mail::assertSent(NewApplicationForJob::class, $elena->email);
    Mail::assertSentCount(2);

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => $elena->email,
        'password' => 'password',
    ]);

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Demo Support Engineer')
        ->assertSee('data-test="job-'.$job->id.'-views">2<', false)
        ->assertSee('data-test="job-'.$job->id.'-applicants">1<', false);

    $this->get(route('employer.applications.show', $application))
        ->assertOk()
        ->assertSee('Ivana Trajkovska')
        ->assertSee('ivana@talentconnect.test')
        ->assertSee('I would like to help during the demo.')
        ->assertSee('New');

    $this->get(route('applications.cv', $application))
        ->assertOk()
        ->assertDownload('sample-cv.pdf');

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Shortlisted->value,
    ])->assertRedirect()
        ->assertSessionHas('status', 'Status updated.');

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

    Mail::assertSent(ApplicationShortlisted::class, $ivana->email);
    Mail::assertSentTimes(ApplicationShortlisted::class, 1);

    $this->patch(route('employer.jobs.close', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job closed.');

    $this->get(route('jobs.show', $job))->assertNotFound();
    $this->get(route('jobs.index'))->assertOk()->assertDontSee('Demo Support Engineer');

    $this->actingAs($elena)
        ->delete(route('employer.jobs.archive', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job archived.');

    $this->get(route('employer.dashboard', ['filter' => 'archived']))
        ->assertOk()
        ->assertSee('Demo Support Engineer');

    $this->patch(route('employer.jobs.restore', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job restored.');

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Demo Support Engineer');

    $this->get(route('jobs.index'))->assertOk()->assertDontSee('Demo Support Engineer');

    $this->post(route('logout'));
    $this->post(route('login.store'), [
        'email' => $ivana->email,
        'password' => 'password',
    ]);

    $this->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('Demo Support Engineer')
        ->assertSee('data-test="withdraw-'.$application->id.'"', false);

    $this->patch(route('applications.withdraw', $application))
        ->assertRedirect(route('applications.mine'))
        ->assertSessionHas('status', 'Application withdrawn.');

    expect($application->refresh()->withdrawn_at)->not->toBeNull()
        ->and($application->status)->toBe(ApplicationStatus::Shortlisted);

    $this->post(route('logout'));
    $this->post(route('login.store'), [
        'email' => $elena->email,
        'password' => 'password',
    ]);

    $this->get(route('employer.applications.index', $job))
        ->assertOk()
        ->assertSee('Withdrawn')
        ->assertSee('Ivana Trajkovska');

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="job-'.$job->id.'-applicants">0<', false);
});
