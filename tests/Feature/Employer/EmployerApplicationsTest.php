<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

function employerApplicantRowTag(string $html, int $applicationId): string
{
    $matched = preg_match(
        '/<tr\b[^>]*data-test="application-row-'.$applicationId.'"[^>]*>/',
        $html,
        $matches,
    );

    expect($matched)->toBe(1);

    return $matches[0];
}

function employerApplicantStatusHtml(string $html, int $applicationId): string
{
    $matched = preg_match(
        '/data-test="application-'.$applicationId.'-status">(.*?)<\/td>/s',
        $html,
        $matches,
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

test('view is allowed for the job owner and the applicant only', function () {
    $owner = User::factory()->employer()->create();
    $otherEmployer = User::factory()->employer()->create();
    $applicant = User::factory()->candidate()->create();
    $otherCandidate = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($applicant, 'candidate')->create();
    $archived = Application::factory()
        ->for(Job::factory()->for($owner, 'employer')->archived())
        ->for($applicant, 'candidate')
        ->create();

    expect($owner->can('view', $application))->toBeTrue()
        ->and($applicant->can('view', $application))->toBeTrue()
        ->and($otherEmployer->can('view', $application))->toBeFalse()
        ->and($otherCandidate->can('view', $application))->toBeFalse()
        ->and($owner->can('view', $archived))->toBeTrue()
        ->and($applicant->can('view', $archived))->toBeTrue()
        ->and($otherEmployer->can('view', $archived))->toBeFalse();
});

test('guests candidates and other employers cannot open applicant pages', function () {
    $owner = User::factory()->employer()->create();
    $applicant = User::factory()->candidate()->create([
        'name' => 'Mina Petrova',
        'email' => 'mina.petrova@example.com',
    ]);
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($applicant, 'candidate')->create([
        'cover_letter' => 'Private cover letter.',
        'status' => ApplicationStatus::New,
    ]);
    $before = Application::query()->findOrFail($application->id);

    $this->get(route('employer.applications.index', $job))->assertRedirect(route('login'));
    $this->get(route('employer.applications.show', $application))->assertRedirect(route('login'));

    $this->actingAs($applicant)
        ->get(route('employer.applications.index', $job))
        ->assertForbidden()
        ->assertDontSee('mina.petrova@example.com');

    $this->actingAs($applicant)
        ->get(route('employer.applications.show', $application))
        ->assertForbidden()
        ->assertDontSee('Private cover letter.');

    $this->actingAs(User::factory()->unverified()->employer()->create())
        ->get(route('employer.applications.index', $job))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs(User::factory()->employer()->create())
        ->get(route('employer.applications.index', $job))
        ->assertForbidden()
        ->assertDontSee('Mina Petrova');

    $this->actingAs(User::factory()->employer()->create())
        ->get(route('employer.applications.show', $application))
        ->assertForbidden()
        ->assertDontSee('Private cover letter.');

    $after = Application::query()->findOrFail($application->id);

    expect($after->getRawOriginal('status'))->toBe($before->getRawOriginal('status'))
        ->and($after->getRawOriginal('updated_at'))->toBe($before->getRawOriginal('updated_at'))
        ->and($after->withdrawn_at)->toBeNull();
});

test('the owner sees applicants and dashboard counts skip withdrawn rows', function () {
    $owner = User::factory()->employer()->create(['company_name' => 'Northwind']);
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $closed = Job::factory()->for($owner, 'employer')->closed()->create(['title' => 'Paused role']);
    $archived = Job::factory()->for($owner, 'employer')->archived()->create(['title' => 'Old role']);

    $mina = User::factory()->candidate()->create([
        'name' => 'Mina Petrova',
        'email' => 'mina.petrova@example.com',
        'phone' => '+38970111222',
    ]);
    $boris = User::factory()->candidate()->create([
        'name' => 'Boris Iliev',
        'email' => 'boris.iliev@example.com',
    ]);
    $cvetanka = User::factory()->candidate()->create([
        'name' => 'Cvetanka Ristova',
        'email' => 'cvetanka.ristova@example.com',
    ]);

    $shortlisted = Application::factory()->for($job)->for($mina, 'candidate')->shortlisted()->create([
        'cover_letter' => 'I built the billing API.',
        'created_at' => '2026-05-02 09:00:00',
    ]);
    $withdrawn = Application::factory()->for($job)->for($boris, 'candidate')->create([
        'cover_letter' => 'Please ignore this letter.',
        'created_at' => '2026-05-04 09:00:00',
        'withdrawn_at' => '2026-05-05 09:00:00',
    ]);
    Application::factory()->for($closed)->for($cvetanka, 'candidate')->create([
        'created_at' => '2026-05-03 09:00:00',
    ]);
    Application::factory()->for($archived)->create([
        'cover_letter' => 'Archived job letter.',
    ]);

    $this->actingAs($owner)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="applicants">2<', false)
        ->assertSee('data-test="new-applicants">1<', false)
        ->assertSee('data-test="job-'.$job->id.'-applicants">1<', false)
        ->assertSee('data-test="job-'.$job->id.'-new-applicants">0<', false)
        ->assertSee('data-test="job-'.$closed->id.'-applicants">1<', false)
        ->assertSee('data-test="job-'.$closed->id.'-new-applicants">1<', false)
        ->assertSee('href="'.route('employer.applications.index', $job).'"', false)
        ->assertSee('href="'.route('employer.applications.index', $closed).'"', false)
        ->assertDontSee('Old role');

    $this->actingAs($owner)
        ->get(route('employer.dashboard', ['filter' => 'archived']))
        ->assertOk()
        ->assertSee('Old role')
        ->assertDontSee(route('employer.applications.index', $archived), false);

    Model::preventLazyLoading();

    try {
        $response = $this->actingAs($owner)
            ->get(route('employer.applications.index', $job))
            ->assertOk()
            ->assertSee('Applicants')
            ->assertSee('Backend role')
            ->assertSee('Filter by status')
            ->assertSeeInOrder(['Boris Iliev', 'Mina Petrova'])
            ->assertSee('boris.iliev@example.com')
            ->assertSee('mina.petrova@example.com')
            ->assertSee($withdrawn->created_at->toFormattedDateString())
            ->assertSee($shortlisted->created_at->toFormattedDateString())
            ->assertSee('href="'.route('employer.applications.show', $withdrawn).'"', false)
            ->assertSee('href="'.route('employer.applications.show', $shortlisted).'"', false)
            ->assertSee('href="'.route('employer.applications.index', ['job' => $job, 'status' => ApplicationStatus::New->value]).'"', false)
            ->assertDontSee('Cvetanka Ristova')
            ->assertDontSee('I built the billing API.')
            ->assertDontSee('+38970111222')
            ->assertDontSee('Archived job letter.');

        $this->actingAs($owner)
            ->get(route('employer.applications.index', $closed))
            ->assertOk()
            ->assertSee('Paused role')
            ->assertSee('Cvetanka Ristova')
            ->assertDontSee('Mina Petrova')
            ->assertDontSee('Boris Iliev');

        $withdrawnStatus = employerApplicantStatusHtml($response->getContent(), $withdrawn->id);
        $activeStatus = employerApplicantStatusHtml($response->getContent(), $shortlisted->id);

        expect(employerApplicantRowTag($response->getContent(), $withdrawn->id))->toContain('text-zinc-400')
            ->and($withdrawnStatus)->toContain('Withdrawn')
            ->and($withdrawnStatus)->toContain('New')
            ->and($withdrawnStatus)->toContain('data-test="withdrawn-'.$withdrawn->id.'"')
            ->and(employerApplicantRowTag($response->getContent(), $shortlisted->id))->not->toContain('text-zinc-400')
            ->and($activeStatus)->toContain('Shortlisted')
            ->and($activeStatus)->not->toContain('Withdrawn');
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('the status query filters applicants and an unknown status shows everyone', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Filter role']);
    $newCandidate = User::factory()->candidate()->create(['name' => 'Mina Petrova']);
    $withdrawnCandidate = User::factory()->candidate()->create(['name' => 'Boris Iliev']);
    $reviewedCandidate = User::factory()->candidate()->create(['name' => 'Cvetanka Ristova']);

    Application::factory()->for($job)->for($newCandidate, 'candidate')->create([
        'status' => ApplicationStatus::New,
    ]);
    $withdrawn = Application::factory()->for($job)->for($withdrawnCandidate, 'candidate')->withdrawn()->create([
        'status' => ApplicationStatus::New,
    ]);
    Application::factory()->for($job)->for($reviewedCandidate, 'candidate')->reviewed()->create();

    $this->actingAs($owner)
        ->get(route('employer.applications.index', ['job' => $job, 'status' => ApplicationStatus::Reviewed->value]))
        ->assertOk()
        ->assertSee('Cvetanka Ristova')
        ->assertDontSee('Mina Petrova')
        ->assertDontSee('Boris Iliev');

    $filtered = $this->actingAs($owner)
        ->get(route('employer.applications.index', ['job' => $job, 'status' => ApplicationStatus::New->value]))
        ->assertOk()
        ->assertSee('Mina Petrova')
        ->assertSee('Boris Iliev')
        ->assertDontSee('Cvetanka Ristova');

    expect(employerApplicantRowTag($filtered->getContent(), $withdrawn->id))->toContain('text-zinc-400')
        ->and(employerApplicantStatusHtml($filtered->getContent(), $withdrawn->id))->toContain('Withdrawn');

    $this->actingAs($owner)
        ->get(route('employer.applications.index', ['job' => $job, 'status' => 'hired']))
        ->assertOk()
        ->assertSee('Mina Petrova')
        ->assertSee('Boris Iliev')
        ->assertSee('Cvetanka Ristova')
        ->assertDontSee('No one has applied yet.');

    $this->actingAs($owner)
        ->get(route('employer.applications.index', ['job' => $job, 'status' => ApplicationStatus::Shortlisted->value]))
        ->assertOk()
        ->assertSee('No applicants with this status.')
        ->assertDontSee('Mina Petrova');
});

test('an empty applicant list tells the owner nobody has applied', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Quiet role']);

    $this->actingAs($owner)
        ->get(route('employer.applications.index', $job))
        ->assertOk()
        ->assertSee('Quiet role')
        ->assertSee('No one has applied yet.')
        ->assertDontSee('data-test="application-row-', false);
});

test('opening an application shows its details and does not change a new status', function () {
    $owner = User::factory()->employer()->create(['company_name' => 'Northwind']);
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $candidate = User::factory()->candidate()->create([
        'name' => 'Mina Petrova',
        'email' => 'mina.petrova@example.com',
        'phone' => '+38970111222',
    ]);
    $application = Application::factory()->for($job)->for($candidate, 'candidate')->create([
        'status' => ApplicationStatus::New,
        'cover_letter' => "Line one\nLine two",
        'created_at' => '2026-05-02 09:00:00',
    ]);
    $before = Application::query()->findOrFail($application->id);

    Model::preventLazyLoading();

    try {
        $this->actingAs($owner)
            ->get(route('employer.applications.show', $application))
            ->assertOk()
            ->assertSee('Mina Petrova')
            ->assertSee('mina.petrova@example.com')
            ->assertSee('+38970111222')
            ->assertSee('Backend role')
            ->assertSee('Northwind')
            ->assertSee('Line one')
            ->assertSee('Line two')
            ->assertSee('New')
            ->assertSee($application->created_at->toFormattedDateString())
            ->assertSee('href="'.route('employer.applications.index', $job).'"', false)
            ->assertDontSee('data-test="withdrawn-badge"', false);
    } finally {
        Model::preventLazyLoading(false);
    }

    $after = Application::query()->findOrFail($application->id);

    expect($after->getRawOriginal('status'))->toBe('new')
        ->and($after->getRawOriginal('status'))->toBe($before->getRawOriginal('status'))
        ->and($after->getRawOriginal('updated_at'))->toBe($before->getRawOriginal('updated_at'))
        ->and($after->withdrawn_at)->toBeNull();

    $withdrawnCandidate = User::factory()->candidate()->create([
        'name' => 'Boris Iliev',
        'email' => 'boris.iliev@example.com',
        'phone' => null,
    ]);
    $withdrawn = Application::factory()->for($job)->for($withdrawnCandidate, 'candidate')->create([
        'status' => ApplicationStatus::New,
        'cover_letter' => null,
        'withdrawn_at' => '2026-05-05 09:00:00',
    ]);
    $withdrawnBefore = Application::query()->findOrFail($withdrawn->id);

    $this->actingAs($owner)
        ->get(route('employer.applications.show', $withdrawn))
        ->assertOk()
        ->assertSee('Boris Iliev')
        ->assertSee('boris.iliev@example.com')
        ->assertSee('Not provided')
        ->assertSee('No cover letter.')
        ->assertSee('New')
        ->assertSee('data-test="withdrawn-badge"', false)
        ->assertSee('Backend role');

    $withdrawnAfter = Application::query()->findOrFail($withdrawn->id);

    expect($withdrawnAfter->getRawOriginal('status'))->toBe('new')
        ->and($withdrawnAfter->getRawOriginal('updated_at'))->toBe($withdrawnBefore->getRawOriginal('updated_at'))
        ->and($withdrawnAfter->withdrawn_at)->not->toBeNull();
});

test('an archived job has no applicant list and its application page stays readable', function () {
    $owner = User::factory()->employer()->create();
    $other = User::factory()->employer()->create();
    $archived = Job::factory()->for($owner, 'employer')->archived()->create(['title' => 'Old role']);
    $application = Application::factory()->for($archived)->create([
        'status' => ApplicationStatus::Reviewed,
        'cover_letter' => 'Still on file.',
    ]);
    $before = Application::query()->findOrFail($application->id);

    $this->actingAs($owner)
        ->get(route('employer.applications.index', $archived))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('employer.applications.show', $application))
        ->assertForbidden()
        ->assertDontSee('Still on file.');

    $this->actingAs($owner)
        ->get(route('employer.applications.show', $application))
        ->assertOk()
        ->assertSee('Old role')
        ->assertSee('Reviewed')
        ->assertSee('Still on file.')
        ->assertSee('href="'.route('employer.dashboard').'"', false)
        ->assertDontSee('href="'.route('employer.applications.index', $archived).'"', false);

    $after = Application::query()->findOrFail($application->id);

    expect($after->getRawOriginal('status'))->toBe($before->getRawOriginal('status'))
        ->and($after->getRawOriginal('updated_at'))->toBe($before->getRawOriginal('updated_at'));
});

test('the applicant list shows ten per page and keeps the status filter', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $reviewed = Application::factory()->for($job)->reviewed()
        ->count(12)
        ->sequence(fn (Sequence $sequence): array => ['created_at' => now()->subDays($sequence->index)])
        ->create();
    // Older than every reviewed row, so only the filter keeps it off page 2.
    $new = Application::factory()->for($job)->create(['created_at' => now()->subMonth()]);
    $query = ['job' => $job, 'status' => 'reviewed'];

    Model::preventLazyLoading();

    try {
        $first = $this->actingAs($owner)
            ->get(route('employer.applications.index', $query))
            ->assertOk()
            ->assertSee('data-flux-pagination', false);
        $second = $this->get(route('employer.applications.index', [...$query, 'page' => 2]))->assertOk();
        $paged = Livewire::withQueryParams(['status' => 'reviewed'])
            ->test('pages::employer.applications', ['job' => $job])
            ->call('nextPage')
            ->assertSet('status', 'reviewed')
            ->assertSet('paginators.page', 2);
        $unfiltered = $this->get(route('employer.applications.index', ['job' => $job, 'page' => 2]))->assertOk();
    } finally {
        Model::preventLazyLoading(false);
    }

    foreach ($reviewed as $index => $application) {
        $row = 'data-test="application-row-'.$application->id.'"';
        $action = 'action="'.route('employer.applications.status', $application).'"';

        if ($index < 10) {
            $first->assertSee($row, false);
            $second->assertDontSee($row, false);
            $paged->assertDontSee($row, false)->assertDontSee($action, false);
        } else {
            $first->assertDontSee($row, false);
            $second->assertSee($row, false);
            $paged->assertSee($row, false)->assertSee($action, false);
        }
    }

    $newRow = 'data-test="application-row-'.$new->id.'"';
    $second->assertDontSee($newRow, false);
    $paged->assertDontSee($newRow, false);
    $unfiltered->assertSee($newRow, false);
});

test('moving the only applicant off the last page shows the page before it', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $applications = Application::factory()->for($job)
        ->count(11)
        ->sequence(fn (Sequence $sequence): array => ['created_at' => now()->subDays($sequence->index)])
        ->create();
    $lastPage = route('employer.applications.index', ['job' => $job, 'status' => 'new', 'page' => 2]);

    $this->actingAs($owner)
        ->from($lastPage)
        ->patch(route('employer.applications.status', $applications->last()), ['status' => 'reviewed'])
        ->assertRedirect($lastPage);

    $this->get($lastPage)
        ->assertOk()
        ->assertSee('Status updated.')
        ->assertDontSee('No applicants with this status.')
        ->assertSee('data-test="application-row-'.$applications->first()->id.'"', false)
        ->assertDontSee('data-test="application-row-'.$applications->last()->id.'"', false)
        ->assertDontSee('data-flux-pagination', false);

    // A filter with no rows at all still says so, whatever the page.
    $this->get(route('employer.applications.index', ['job' => $job, 'status' => 'rejected', 'page' => 2]))
        ->assertOk()
        ->assertSee('No applicants with this status.');
});
