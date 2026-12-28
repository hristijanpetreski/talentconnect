<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

test('guests employers and unverified candidates cannot open my applications', function () {
    $this->get(route('applications.mine'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->employer()->create())
        ->get(route('applications.mine'))
        ->assertForbidden();

    $this->actingAs(User::factory()->unverified()->candidate()->create())
        ->get(route('applications.mine'))
        ->assertRedirect(route('verification.notice'));
});

test('my applications lists the candidate applications newest first', function () {
    $employer = User::factory()->employer()->create([
        'name' => 'Ada Lovelace',
        'company_name' => 'Analytical Engines',
    ]);
    $otherEmployer = User::factory()->employer()->create([
        'name' => 'Grace Hopper',
        'company_name' => null,
    ]);
    $candidate = User::factory()->candidate()->create();
    $other = User::factory()->candidate()->create();

    $older = Job::factory()->for($employer, 'employer')->create(['title' => 'Compiler engineer']);
    $newer = Job::factory()->for($otherEmployer, 'employer')->create(['title' => 'Systems engineer']);
    $closed = Job::factory()->for($employer, 'employer')->closed()->create(['title' => 'Closed analyst']);
    $archived = Job::factory()->for($employer, 'employer')->archived()->create(['title' => 'Archived writer']);
    $someoneElses = Job::factory()->for($employer, 'employer')->create(['title' => 'Secret role']);

    Application::factory()->for($older)->for($candidate, 'candidate')->create([
        'status' => ApplicationStatus::Reviewed,
        'created_at' => '2026-03-01 10:00:00',
    ]);
    $latest = Application::factory()->for($newer)->for($candidate, 'candidate')->create([
        'status' => ApplicationStatus::New,
        'created_at' => '2026-05-01 10:00:00',
    ]);
    Application::factory()->for($closed)->for($candidate, 'candidate')->rejected()->create([
        'created_at' => '2026-04-01 10:00:00',
    ]);
    $withdrawn = Application::factory()->for($archived)->for($candidate, 'candidate')->withdrawn()->create([
        'created_at' => '2026-02-01 10:00:00',
    ]);
    Application::factory()->for($someoneElses)->for($other, 'candidate')->create([
        'status' => ApplicationStatus::Shortlisted,
    ]);

    Model::preventLazyLoading();

    try {
        $this->actingAs($candidate)
            ->get(route('applications.mine'))
            ->assertOk()
            ->assertSee('My applications')
            ->assertSeeInOrder([
                'Systems engineer',
                'Closed analyst',
                'Compiler engineer',
                'Archived writer',
            ])
            ->assertSee('Analytical Engines')
            ->assertSee('Grace Hopper')
            ->assertSee($latest->created_at->toFormattedDateString())
            ->assertSee('New')
            ->assertSee('Reviewed')
            ->assertSee('Rejected')
            ->assertSee('Withdrawn')
            ->assertSee('data-test="withdrawn-'.$withdrawn->id.'"', false)
            ->assertDontSee('data-test="withdraw-'.$withdrawn->id.'"', false)
            ->assertSee('href="'.route('jobs.show', $newer).'"', false)
            ->assertDontSee('Secret role')
            ->assertDontSee('Shortlisted')
            ->assertDontSee('href="'.route('jobs.show', $closed).'"', false)
            ->assertDontSee('href="'.route('jobs.show', $archived).'"', false);
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('an empty application list points the candidate at the job board', function () {
    $this->actingAs(User::factory()->candidate()->create())
        ->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('You have not applied for a job yet.')
        ->assertSee(route('jobs.index'), false)
        ->assertDontSee('data-test="withdraw-', false);
});

test('a candidate can withdraw until the application is rejected', function () {
    $candidate = User::factory()->candidate()->create();
    $other = User::factory()->candidate()->create();
    $open = Application::factory()->for($candidate, 'candidate')->reviewed()->create();
    $rejected = Application::factory()->for($candidate, 'candidate')->rejected()->create();

    expect($candidate->can('withdraw', $open))->toBeTrue()
        ->and($candidate->can('withdraw', $rejected))->toBeFalse()
        ->and($other->can('withdraw', $open))->toBeFalse();

    $this->patch(route('applications.withdraw', $open))
        ->assertRedirect(route('login'));

    $this->actingAs($candidate)
        ->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('Withdraw this application?', false)
        ->assertSee('data-test="withdraw-'.$open->id.'"', false)
        ->assertSee(route('applications.withdraw', $open), false)
        ->assertDontSee('data-test="withdraw-'.$rejected->id.'"', false);

    $this->actingAs($candidate)
        ->followingRedirects()
        ->patch(route('applications.withdraw', $open))
        ->assertOk()
        ->assertSee('Application withdrawn.')
        ->assertSee('data-test="status-message"', false)
        ->assertSee('data-test="withdrawn-'.$open->id.'"', false)
        ->assertDontSee('data-test="withdraw-'.$open->id.'"', false);

    $open->refresh();

    expect($open->withdrawn_at)->not->toBeNull()
        ->and($open->status)->toBe(ApplicationStatus::Reviewed)
        ->and($rejected->refresh()->withdrawn_at)->toBeNull();

    $this->actingAs($candidate)
        ->patch(route('applications.withdraw', $rejected))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('applications.withdraw', $open))
        ->assertForbidden();

    $this->actingAs(User::factory()->employer()->create())
        ->patch(route('applications.withdraw', $open))
        ->assertForbidden();

    $this->actingAs(User::factory()->unverified()->candidate()->create())
        ->patch(route('applications.withdraw', $open))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($candidate)
        ->patch(route('applications.withdraw', 9999))
        ->assertNotFound();

    expect($open->refresh()->status)->toBe(ApplicationStatus::Reviewed)
        ->and($rejected->refresh()->withdrawn_at)->toBeNull()
        ->and($rejected->status)->toBe(ApplicationStatus::Rejected);
});

test('withdrawing is confirmed in a modal that holds the patch form', function () {
    $candidate = User::factory()->candidate()->create();
    $job = Job::factory()->create(['title' => 'Compiler engineer']);
    $application = Application::factory()->for($job)->for($candidate, 'candidate')->create();

    $response = $this->actingAs($candidate)
        ->get(route('applications.mine'))
        ->assertOk()
        ->assertDontSee('return confirm(', false);

    preg_match(
        '/<dialog[^>]*data-modal="withdraw-application-'.$application->id.'".*?<\/dialog>/s',
        $response->getContent(),
        $matches,
    );

    expect($matches[0] ?? '')
        ->toContain('Withdraw this application?')
        ->toContain('Your application for Compiler engineer will be marked as withdrawn.')
        ->toContain('action="'.route('applications.withdraw', $application).'"')
        ->toContain('name="_method" value="PATCH"')
        ->toContain('name="_token"')
        ->toContain('data-test="confirm-withdraw-'.$application->id.'"');
});

test('withdrawing an already withdrawn application does nothing', function () {
    $candidate = User::factory()->candidate()->create();
    $application = Application::factory()->for($candidate, 'candidate')->shortlisted()->withdrawn()->create();
    $application->refresh();
    $withdrawnAt = $application->withdrawn_at;
    $updatedAt = $application->updated_at;

    expect($candidate->can('withdraw', $application))->toBeTrue();

    $this->travel(10)->minutes();

    $this->actingAs($candidate)
        ->followingRedirects()
        ->patch(route('applications.withdraw', $application))
        ->assertOk()
        ->assertSee('This application is already withdrawn.')
        ->assertSee('data-test="status-message"', false)
        ->assertDontSee('Application withdrawn.');

    $application->refresh();

    expect($application->withdrawn_at?->equalTo($withdrawnAt))->toBeTrue()
        ->and($application->updated_at?->equalTo($updatedAt))->toBeTrue()
        ->and($application->status)->toBe(ApplicationStatus::Shortlisted);
});

test('my applications shows ten per page', function () {
    $candidate = User::factory()->candidate()->create();
    $applications = Application::factory()->for($candidate, 'candidate')
        ->count(12)
        ->sequence(fn (Sequence $sequence): array => ['created_at' => now()->subDays($sequence->index)])
        ->create();

    Model::preventLazyLoading();

    try {
        $first = $this->actingAs($candidate)
            ->get(route('applications.mine'))
            ->assertOk()
            ->assertSee('data-flux-pagination', false);
        $second = $this->get(route('applications.mine', ['page' => 2]))->assertOk();
        // A page that is too high lands on the last one.
        $tooHigh = $this->get(route('applications.mine', ['page' => 9]))
            ->assertOk()
            ->assertDontSee('You have not applied for a job yet.');
        $paged = Livewire::test('pages::candidate.my-applications')
            ->call('nextPage')
            ->assertSet('paginators.page', 2);
    } finally {
        Model::preventLazyLoading(false);
    }

    foreach ($applications as $index => $application) {
        $row = 'data-test="application-row-'.$application->id.'"';
        $action = 'action="'.route('applications.withdraw', $application).'"';

        if ($index < 10) {
            $first->assertSee($row, false);
        } else {
            $first->assertDontSee($row, false);
        }

        foreach ([$second, $tooHigh, $paged] as $page) {
            if ($index < 10) {
                $page->assertDontSee($row, false)->assertDontSee($action, false);
            } else {
                $page->assertSee($row, false)->assertSee($action, false);
            }
        }
    }
});

test('ten applications fit on one page without pagination', function () {
    $candidate = User::factory()->candidate()->create();
    Application::factory()->for($candidate, 'candidate')->count(10)->create();

    $this->actingAs($candidate)
        ->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('data-flux-table', false)
        ->assertDontSee('data-flux-pagination', false);
});
