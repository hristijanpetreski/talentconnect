<?php

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function employerJobPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Support engineer',
        'description' => 'Help customers get unstuck.',
        'location' => 'Skopje',
        'category' => 'IT',
        'employment_type' => EmploymentType::FullTime->value,
        'salary' => '50.000 MKD',
    ], $overrides);
}

test('guests are redirected to login before they can manage jobs', function () {
    $job = Job::factory()->create();

    $this->get(route('employer.jobs.create'))->assertRedirect(route('login'));
    $this->post(route('employer.jobs.store'), employerJobPayload())->assertRedirect(route('login'));
    $this->get(route('employer.jobs.edit', $job))->assertRedirect(route('login'));
    $this->patch(route('employer.jobs.close', $job))->assertRedirect(route('login'));

    expect($job->refresh()->closed_at)->toBeNull();
});

test('candidates and unverified employers cannot manage jobs', function () {
    $job = Job::factory()->create(['title' => 'Untouched role']);
    $candidate = User::factory()->candidate()->create();
    $unverified = User::factory()->unverified()->employer()->create();

    $this->actingAs($candidate)->get(route('employer.jobs.create'))->assertForbidden();
    $this->actingAs($candidate)->post(route('employer.jobs.store'), employerJobPayload())->assertForbidden();
    $this->actingAs($candidate)->get(route('employer.jobs.edit', $job))->assertForbidden();
    $this->actingAs($candidate)->patch(route('employer.jobs.close', $job))->assertForbidden();
    $this->actingAs($candidate)->delete(route('employer.jobs.archive', $job))->assertForbidden();

    $this->actingAs($unverified)
        ->get(route('employer.jobs.create'))
        ->assertRedirect(route('verification.notice'));

    expect($job->refresh()->title)->toBe('Untouched role')
        ->and($job->closed_at)->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and(Job::query()->where('title', 'Support engineer')->exists())->toBeFalse();
});

test('an ownership check returns 403 when another employer manages the job', function () {
    $owner = User::factory()->employer()->create();
    $other = User::factory()->employer()->create();
    $candidate = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create([
        'title' => 'Secret posting',
        'views' => 3,
    ]);

    expect($owner->can('view', $job))->toBeTrue()
        ->and($owner->can('edit', $job))->toBeTrue()
        ->and($owner->can('close', $job))->toBeTrue()
        ->and($owner->can('reopen', $job))->toBeTrue()
        ->and($owner->can('archive', $job))->toBeTrue()
        ->and($owner->can('restore', $job))->toBeTrue()
        ->and($owner->can('create', Job::class))->toBeTrue()
        ->and($other->can('view', $job))->toBeFalse()
        ->and($other->can('edit', $job))->toBeFalse()
        ->and($other->can('close', $job))->toBeFalse()
        ->and($other->can('reopen', $job))->toBeFalse()
        ->and($other->can('archive', $job))->toBeFalse()
        ->and($other->can('restore', $job))->toBeFalse()
        ->and($candidate->can('view', $job))->toBeFalse()
        ->and($candidate->can('edit', $job))->toBeFalse()
        ->and($candidate->can('create', Job::class))->toBeFalse();

    $this->actingAs($other)
        ->get(route('employer.jobs.edit', $job))
        ->assertForbidden()
        ->assertDontSee('Secret posting');

    $this->actingAs($other)
        ->put(route('employer.jobs.update', $job), employerJobPayload(['title' => 'Stolen']))
        ->assertForbidden();

    $this->actingAs($other)->patch(route('employer.jobs.close', $job))->assertForbidden();
    $this->actingAs($other)->patch(route('employer.jobs.reopen', $job))->assertForbidden();
    $this->actingAs($other)->delete(route('employer.jobs.archive', $job))->assertForbidden();

    expect($job->refresh()->title)->toBe('Secret posting')
        ->and($job->closed_at)->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and($job->views)->toBe(3);

    $job->delete();

    $this->actingAs($other)
        ->patch(route('employer.jobs.restore', $job))
        ->assertForbidden();

    expect($job->refresh()->trashed())->toBeTrue();
});

test('an employer can post a job that stays open and ignores forged owner fields', function () {
    $employer = User::factory()->employer()->create();
    $other = User::factory()->employer()->create();

    $this->actingAs($employer)
        ->post(route('employer.jobs.store'), employerJobPayload([
            'title' => 'Support engineer',
            'user_id' => $other->id,
            'views' => 40,
            'closed_at' => now()->toDateTimeString(),
        ]))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job posted.');

    $job = Job::query()->where('title', 'Support engineer')->firstOrFail();

    expect($job->user_id)->toBe($employer->id)
        ->and($job->views)->toBe(0)
        ->and($job->closed_at)->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and($job->description)->toBe('Help customers get unstuck.')
        ->and($job->location)->toBe('Skopje')
        ->and($job->category)->toBe('IT')
        ->and($job->employment_type)->toBe(EmploymentType::FullTime)
        ->and($job->salary)->toBe('50.000 MKD');

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Job posted.')
        ->assertSee('Support engineer')
        ->assertSee('data-test="open-jobs">1<', false);

    $this->get(route('jobs.index'))->assertOk()->assertSee('Support engineer');
});

test('salary is optional and a 100 character salary is stored', function () {
    $employer = User::factory()->employer()->create();
    $salary = str_repeat('a', 100);

    $this->actingAs($employer)
        ->post(route('employer.jobs.store'), employerJobPayload([
            'title' => 'Unpaid internship',
            'salary' => '',
        ]))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job posted.');

    $job = Job::query()->where('title', 'Unpaid internship')->firstOrFail();

    expect($job->salary)->toBeNull();

    $this->actingAs($employer)
        ->put(route('employer.jobs.update', $job), employerJobPayload([
            'title' => 'Unpaid internship',
            'salary' => $salary,
        ]))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job updated.');

    expect($job->refresh()->salary)->toBe($salary)
        ->and($job->user_id)->toBe($employer->id)
        ->and($job->views)->toBe(0);
});

test('updating a job keeps the owner and the view count', function () {
    $employer = User::factory()->employer()->create();
    $other = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Old title',
        'views' => 9,
        'description' => 'Original description.',
    ]);

    $this->actingAs($employer)
        ->put(route('employer.jobs.update', $job), employerJobPayload([
            'title' => 'New title',
            'description' => 'Updated description.',
            'user_id' => $other->id,
            'views' => 100,
        ]))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job updated.');

    expect($job->refresh()->title)->toBe('New title')
        ->and($job->description)->toBe('Updated description.')
        ->and($job->user_id)->toBe($employer->id)
        ->and($job->views)->toBe(9)
        ->and($job->closed_at)->toBeNull();
});

test('the create form posts to the store route and redisplays validation errors', function () {
    $employer = User::factory()->employer()->create();

    $this->actingAs($employer)
        ->get(route('employer.jobs.create'))
        ->assertOk()
        ->assertSee('Post a job')
        ->assertSee('action="'.route('employer.jobs.store').'"', false);

    $this->actingAs($employer)
        ->from(route('employer.jobs.create'))
        ->post(route('employer.jobs.store'), employerJobPayload([
            'title' => '',
            'description' => 'Please keep this description',
        ]))
        ->assertRedirect(route('employer.jobs.create'));

    $this->get(route('employer.jobs.create'))
        ->assertOk()
        ->assertSee('The title field is required.')
        ->assertSee('Please keep this description');

    expect($employer->jobs()->count())->toBe(0);
});

test('the edit form shows the job and posts to the update route', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Backend Developer',
        'description' => 'Build APIs.',
        'location' => 'Skopje',
        'category' => 'IT',
        'employment_type' => EmploymentType::Contract,
        'salary' => '70.000 MKD',
    ]);

    $this->actingAs($employer)
        ->get(route('employer.jobs.edit', $job))
        ->assertOk()
        ->assertSee('Edit job')
        ->assertSee('Build APIs.')
        ->assertSee('value="Backend Developer"', false)
        ->assertSee('value="Skopje"', false)
        ->assertSee('value="70.000 MKD"', false)
        ->assertSee('value="IT" selected', false)
        ->assertSee('value="contract" selected', false)
        ->assertSee('action="'.route('employer.jobs.update', $job).'"', false)
        ->assertSee('name="_method" value="PUT"', false);
});

test('creating and updating a job rejects invalid fields', function (string $action, array $override, string $field) {
    $employer = User::factory()->employer()->create();
    $payload = employerJobPayload($override);

    if ($action === 'store') {
        $this->actingAs($employer)
            ->from(route('employer.jobs.create'))
            ->post(route('employer.jobs.store'), $payload)
            ->assertRedirect(route('employer.jobs.create'))
            ->assertSessionHasErrors($field);

        expect($employer->jobs()->count())->toBe(0);

        return;
    }

    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Keep me',
        'description' => 'Original description',
    ]);

    $this->actingAs($employer)
        ->from(route('employer.jobs.edit', $job))
        ->put(route('employer.jobs.update', $job), $payload)
        ->assertRedirect(route('employer.jobs.edit', $job))
        ->assertSessionHasErrors($field);

    expect($job->refresh()->title)->toBe('Keep me')
        ->and($job->description)->toBe('Original description');
})->with([
    'store blank title' => ['store', ['title' => ''], 'title'],
    'update blank title' => ['update', ['title' => ''], 'title'],
    'store whitespace title' => ['store', ['title' => '   '], 'title'],
    'store title too long' => ['store', ['title' => str_repeat('a', 151)], 'title'],
    'update title too long' => ['update', ['title' => str_repeat('a', 151)], 'title'],
    'store blank description' => ['store', ['description' => ''], 'description'],
    'update blank description' => ['update', ['description' => ''], 'description'],
    'store blank location' => ['store', ['location' => ''], 'location'],
    'update blank location' => ['update', ['location' => ''], 'location'],
    'store location too long' => ['store', ['location' => str_repeat('a', 101)], 'location'],
    'update location too long' => ['update', ['location' => str_repeat('a', 101)], 'location'],
    'store category outside the list' => ['store', ['category' => 'Hospitality'], 'category'],
    'update category outside the list' => ['update', ['category' => 'Hospitality'], 'category'],
    'store invalid employment type' => ['store', ['employment_type' => 'permanent'], 'employment_type'],
    'update invalid employment type' => ['update', ['employment_type' => 'permanent'], 'employment_type'],
    'store salary too long' => ['store', ['salary' => str_repeat('a', 101)], 'salary'],
    'update salary too long' => ['update', ['salary' => str_repeat('a', 101)], 'salary'],
]);

test('closing a job removes it from the board and reopening puts it back', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Board role',
        'views' => 6,
    ]);

    $this->get(route('jobs.index'))->assertOk()->assertSee('Board role');
    $this->get(route('jobs.show', $job))->assertOk();
    expect($job->refresh()->views)->toBe(7);

    $this->actingAs($employer)
        ->patch(route('employer.jobs.close', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job closed.');

    expect($job->refresh()->closed_at)->not->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and($job->views)->toBe(7);

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Job closed.')
        ->assertSee('Board role')
        ->assertSee('data-test="job-'.$job->id.'-status">Closed<', false)
        ->assertSee('data-test="closed-jobs">1<', false)
        ->assertSee('data-test="open-jobs">0<', false)
        ->assertSee('action="'.route('employer.jobs.reopen', $job).'"', false)
        ->assertDontSee('action="'.route('employer.jobs.close', $job).'"', false);

    $this->get(route('jobs.index'))->assertOk()->assertDontSee('Board role');
    $this->get(route('jobs.show', $job))->assertNotFound();
    expect($job->refresh()->views)->toBe(7);

    $this->actingAs($employer)
        ->patch(route('employer.jobs.reopen', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job reopened.');

    expect($job->refresh()->closed_at)->toBeNull();

    $this->get(route('jobs.index'))->assertOk()->assertSee('Board role');
    $this->get(route('jobs.show', $job))->assertOk();

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="job-'.$job->id.'-status">Open<', false)
        ->assertSee('data-test="open-jobs">1<', false)
        ->assertSee('action="'.route('employer.jobs.close', $job).'"', false);
});

test('archiving hides a job from the board and the default dashboard until it is restored', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Archive me',
        'created_at' => '2026-03-15 12:00:00',
    ]);
    Job::factory()->for($employer, 'employer')->create(['title' => 'Stay listed']);

    $this->actingAs($employer)
        ->delete(route('employer.jobs.archive', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job archived.');

    expect($job->refresh()->trashed())->toBeTrue()
        ->and(Job::withTrashed()->whereKey($job->id)->exists())->toBeTrue()
        ->and(Job::query()->whereKey($job->id)->exists())->toBeFalse();

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Job archived.')
        ->assertSee('Stay listed')
        ->assertDontSee('Archive me')
        ->assertDontSee('action="'.route('employer.jobs.restore', $job).'"', false);

    $this->get(route('jobs.index'))->assertOk()->assertDontSee('Archive me')->assertSee('Stay listed');
    $this->get(route('jobs.show', $job))->assertNotFound();

    $this->actingAs($employer)
        ->get(route('employer.dashboard', ['filter' => 'archived']))
        ->assertOk()
        ->assertSee('Archive me')
        ->assertSee($job->created_at->toFormattedDateString())
        ->assertSee('data-test="job-'.$job->id.'-status">Archived<', false)
        ->assertDontSee('Stay listed')
        ->assertSee('action="'.route('employer.jobs.restore', $job).'"', false)
        ->assertDontSee('action="'.route('employer.jobs.archive', $job).'"', false)
        ->assertDontSee(route('employer.jobs.edit', $job), false);

    $this->get(route('employer.jobs.edit', $job))->assertNotFound();

    $this->actingAs($employer)
        ->patch(route('employer.jobs.restore', $job))
        ->assertRedirect(route('employer.dashboard'))
        ->assertSessionHas('status', 'Job restored.');

    expect($job->refresh()->trashed())->toBeFalse()
        ->and($job->closed_at)->toBeNull();

    $this->get(route('jobs.index'))->assertOk()->assertSee('Archive me');

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('Archive me')
        ->assertSee('Stay listed');

    $this->actingAs($employer)
        ->get(route('employer.dashboard', ['filter' => 'archived']))
        ->assertOk()
        ->assertDontSee('Archive me')
        ->assertSee('No archived jobs.');
});

test('archiving is confirmed in a modal that holds the delete form', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create(['title' => 'Confirm role']);

    $html = $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertDontSee('return confirm(', false)
        ->assertSee("\$dispatch('modal-show', { name: 'archive-job-{$job->id}' })", false)
        ->getContent();

    $matched = preg_match('/<dialog\b[^>]*data-modal="archive-job-'.$job->id.'".*?<\/dialog>/s', $html, $matches);

    expect($matched)->toBe(1)
        ->and($matches[0])->toContain('Archive this job?')
        ->and($matches[0])->toContain('Confirm role')
        ->and($matches[0])->toContain('action="'.route('employer.jobs.archive', $job).'"')
        ->and($matches[0])->toContain('name="_method" value="DELETE"')
        ->and(substr_count($html, 'action="'.route('employer.jobs.archive', $job).'"'))->toBe(1);
});

test('dashboard counts exclude withdrawn applications and other employers', function () {
    $employer = User::factory()->employer()->create();
    $open = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Counted role',
        'views' => 4,
        'created_at' => '2026-04-02 09:00:00',
    ]);
    $closed = Job::factory()->for($employer, 'employer')->closed()->create([
        'title' => 'Closed counted role',
    ]);
    Job::factory()->for($employer, 'employer')->archived()->create([
        'title' => 'Archived counted role',
    ]);

    Application::factory()->for($open)->create(['status' => ApplicationStatus::New]);
    Application::factory()->for($open)->reviewed()->create();
    Application::factory()->for($open)->withdrawn()->create(['status' => ApplicationStatus::New]);
    Application::factory()->for($closed)->create(['status' => ApplicationStatus::New]);

    $otherJob = Job::factory()->create(['title' => 'Other company role']);
    Application::factory()->for($otherJob)->create(['status' => ApplicationStatus::New]);

    Model::preventLazyLoading();

    try {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee('Counted role')
            ->assertSee('Closed counted role')
            ->assertDontSee('Archived counted role')
            ->assertDontSee('Other company role')
            ->assertSee('data-test="open-jobs">1<', false)
            ->assertSee('data-test="closed-jobs">1<', false)
            ->assertSee('data-test="applicants">3<', false)
            ->assertSee('data-test="new-applicants">2<', false)
            ->assertSee('data-test="job-'.$open->id.'-views">4<', false)
            ->assertSee('data-test="job-'.$open->id.'-applicants">2<', false)
            ->assertSee('data-test="job-'.$open->id.'-new-applicants">1<', false)
            ->assertSee('data-test="job-'.$closed->id.'-applicants">1<', false)
            ->assertSee('data-test="job-'.$closed->id.'-new-applicants">1<', false)
            ->assertSee($open->created_at->toFormattedDateString())
            ->assertSee('href="'.route('employer.jobs.edit', $open).'"', false)
            ->assertSee('action="'.route('employer.jobs.close', $open).'"', false)
            ->assertSee('action="'.route('employer.jobs.archive', $open).'"', false);

        $lazyApplicationQueries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(function (string $query): bool {
                $readsApplications = str_contains($query, 'from "applications"')
                    || str_contains($query, 'from applications');

                return $readsApplications && ! str_contains($query, 'job_listings');
            });

        expect($lazyApplicationQueries)->toBeEmpty();
    } finally {
        Model::preventLazyLoading(false);
        DB::disableQueryLog();
    }
});

test('an unknown dashboard filter shows the active list', function () {
    $employer = User::factory()->employer()->create();
    Job::factory()->for($employer, 'employer')->create(['title' => 'Visible role']);
    Job::factory()->for($employer, 'employer')->archived()->create(['title' => 'Hidden role']);

    $this->actingAs($employer)
        ->get(route('employer.dashboard', ['filter' => 'nope']))
        ->assertOk()
        ->assertSee('Visible role')
        ->assertDontSee('Hidden role');
});

test('dashboard counts match the seeded applications and exclude withdrawn rows', function () {
    Storage::fake('local');

    $this->seed();

    $elena = User::query()->where('email', 'elena@talentconnect.test')->firstOrFail();
    $marko = User::query()->where('email', 'marko@talentconnect.test')->firstOrFail();

    $backend = Job::query()->where('title', 'Backend Developer')->firstOrFail();
    $analyst = Job::query()->where('title', 'Data Analyst')->firstOrFail();
    $writer = Job::onlyTrashed()->where('title', 'Content Writer')->firstOrFail();

    $this->actingAs($elena)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="open-jobs">8<', false)
        ->assertSee('data-test="closed-jobs">1<', false)
        ->assertSee('data-test="applicants">5<', false)
        ->assertSee('data-test="new-applicants">2<', false)
        ->assertSee('Backend Developer')
        ->assertSee('Data Analyst')
        ->assertDontSee('Content Writer')
        ->assertDontSee('Brand Designer')
        ->assertSee('data-test="job-'.$backend->id.'-views">42<', false)
        ->assertSee('data-test="job-'.$backend->id.'-applicants">1<', false)
        ->assertSee('data-test="job-'.$backend->id.'-new-applicants">1<', false)
        ->assertSee('data-test="job-'.$backend->id.'-status">Open<', false)
        ->assertSee('data-test="job-'.$analyst->id.'-applicants">1<', false)
        ->assertSee('data-test="job-'.$analyst->id.'-new-applicants">0<', false)
        ->assertSee('data-test="job-'.$analyst->id.'-status">Closed<', false)
        ->assertSee('data-test="job-'.$analyst->id.'-views">60<', false)
        ->assertSee('action="'.route('employer.jobs.reopen', $analyst).'"', false)
        ->assertSee('action="'.route('employer.jobs.close', $backend).'"', false);

    $this->actingAs($elena)
        ->get(route('employer.dashboard', ['filter' => 'archived']))
        ->assertOk()
        ->assertSee('Content Writer')
        ->assertDontSee('Backend Developer')
        ->assertSee('action="'.route('employer.jobs.restore', $writer).'"', false);

    $this->actingAs($marko)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="open-jobs">4<', false)
        ->assertSee('data-test="closed-jobs">1<', false)
        ->assertSee('data-test="applicants">0<', false)
        ->assertSee('data-test="new-applicants">0<', false)
        ->assertSee('Brand Designer')
        ->assertSee('UX Designer')
        ->assertDontSee('Backend Developer')
        ->assertDontSee('Content Writer');
});

test('the dashboard lists ten jobs per page and its totals count every page', function (string $filter) {
    $employer = User::factory()->employer()->create();
    $archived = $filter === 'archived';
    $query = array_filter(['filter' => $filter]);

    $jobs = Job::factory()->for($employer, 'employer')
        ->count(12)
        ->sequence(fn (Sequence $sequence): array => [
            'created_at' => now()->subDays($sequence->index),
            'deleted_at' => $archived ? now() : null,
        ])
        ->create();

    // Two jobs in the other list must not appear in this one.
    $others = Job::factory()->for($employer, 'employer')->count(2)->create([
        'created_at' => now()->addDay(),
        'deleted_at' => $archived ? null : now(),
    ]);

    Model::preventLazyLoading();

    try {
        $first = $this->actingAs($employer)
            ->get(route('employer.dashboard', $query))
            ->assertOk()
            ->assertSee('data-flux-pagination', false)
            ->assertSee('data-test="open-jobs">'.($archived ? 2 : 12).'<', false);

        // A page that is too high lands on the last one.
        $second = $this->get(route('employer.dashboard', [...$query, 'page' => 2]))->assertOk();
        $tooHigh = $this->get(route('employer.dashboard', [...$query, 'page' => 9]))
            ->assertOk()
            ->assertDontSee('You have not posted a job yet.')
            ->assertDontSee('No archived jobs.');

        $paged = Livewire::withQueryParams($query)
            ->test('pages::employer.dashboard')
            ->call('nextPage')
            ->assertSet('filter', $filter)
            ->assertSet('paginators.page', 2);
    } finally {
        Model::preventLazyLoading(false);
    }

    foreach ($jobs as $index => $job) {
        $row = 'data-test="job-row-'.$job->id.'"';
        $action = 'action="'.route($archived ? 'employer.jobs.restore' : 'employer.jobs.archive', $job).'"';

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

    foreach ($others as $job) {
        $first->assertDontSee('data-test="job-row-'.$job->id.'"', false);
        $paged->assertDontSee('data-test="job-row-'.$job->id.'"', false);
    }

    $second->assertSee('data-test="open-jobs">'.($archived ? 2 : 12).'<', false);
})->with([
    'active' => '',
    'archived' => 'archived',
]);

test('the dashboard shows no pagination until a list needs a second page', function () {
    $employer = User::factory()->employer()->create();

    $this->actingAs($employer)
        ->get(route('employer.dashboard', ['page' => 3]))
        ->assertOk()
        ->assertSee('You have not posted a job yet.')
        ->assertDontSee('data-flux-pagination', false);

    Job::factory()->for($employer, 'employer')->count(10)->create();

    $this->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-flux-table', false)
        ->assertDontSee('data-flux-pagination', false);
});
