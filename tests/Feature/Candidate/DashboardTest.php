<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Suggestion order from the spec, computed without the dashboard query.
 *
 * @return list<string>
 */
function suggestedJobTitles(User $candidate): array
{
    $appliedIds = $candidate->applications()->pluck('job_id');

    $open = Job::query()
        ->open()
        ->get()
        ->reject(fn (Job $job): bool => $appliedIds->contains($job->id))
        ->sort(function (Job $left, Job $right): int {
            $byDate = $right->created_at <=> $left->created_at;

            return $byDate !== 0 ? $byDate : ($right->id <=> $left->id);
        })
        ->values();

    $category = $candidate->preferred_category;

    if (! filled($category)) {
        return $open->take(5)->pluck('title')->all();
    }

    $preferred = $open->where('category', $category)->values();
    $others = $open->where('category', '!=', $category)->values();

    return $preferred->concat($others)->take(5)->pluck('title')->all();
}

function applicationStatusHtml(string $html, int $applicationId): string
{
    $matched = preg_match(
        '/data-test="application-'.$applicationId.'-status">(.*?)<\/td>/s',
        $html,
        $matches,
    );

    expect($matched)->toBe(1);

    return $matches[1];
}

test('the application count includes withdrawn applications and ignores other candidates', function () {
    $candidate = User::factory()->candidate()->create();
    $other = User::factory()->candidate()->create();

    Application::factory()->for($candidate, 'candidate')->count(2)->create();
    Application::factory()->for($candidate, 'candidate')->withdrawn()->create();
    Application::factory()->for($other, 'candidate')->count(2)->create();

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('Including withdrawn applications.')
        ->assertSee('data-test="application-count">3<', false)
        ->assertDontSee('data-test="application-count">5<', false)
        ->assertDontSee('data-test="application-count">2<', false);
});

test('the dashboard lists the three newest applications with company and date', function () {
    $candidate = User::factory()->candidate()->create();
    $solo = User::factory()->employer()->create([
        'name' => 'Solo Owner',
        'company_name' => null,
    ]);
    $named = User::factory()->employer()->create([
        'company_name' => 'Horizon Labs',
    ]);

    $oldest = Job::factory()->for($solo, 'employer')->create(['title' => 'Oldest role']);
    $third = Job::factory()->for($named, 'employer')->create(['title' => 'Third role']);
    $second = Job::factory()->for($solo, 'employer')->create(['title' => 'Second role']);
    $newest = Job::factory()->for($named, 'employer')->create(['title' => 'Newest role']);

    $oldestApplication = Application::factory()->for($oldest)->for($candidate, 'candidate')->create([
        'created_at' => now()->subDays(4),
        'status' => ApplicationStatus::New,
    ]);
    $thirdApplication = Application::factory()->for($third)->for($candidate, 'candidate')->create([
        'created_at' => now()->subDays(3),
        'status' => ApplicationStatus::Reviewed,
    ]);
    $secondApplication = Application::factory()->for($second)->for($candidate, 'candidate')->create([
        'created_at' => now()->subDay(),
        'status' => ApplicationStatus::Shortlisted,
    ]);
    $newestApplication = Application::factory()->for($newest)->for($candidate, 'candidate')->rejected()->create([
        'created_at' => now(),
    ]);

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('data-test="application-count">4<', false)
        ->assertSeeInOrder([
            'Newest role',
            'Horizon Labs',
            $newestApplication->created_at->toFormattedDateString(),
            'Rejected',
            'Second role',
            'Solo Owner',
            $secondApplication->created_at->toFormattedDateString(),
            'Shortlisted',
            'Third role',
            'Horizon Labs',
            $thirdApplication->created_at->toFormattedDateString(),
            'Reviewed',
        ])
        ->assertDontSee('Oldest role');

    $this->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('data-test="application-row-'.$newestApplication->id.'"', false)
        ->assertSee('data-test="application-row-'.$secondApplication->id.'"', false)
        ->assertSee('data-test="application-row-'.$thirdApplication->id.'"', false)
        ->assertSee('data-test="application-row-'.$oldestApplication->id.'"', false)
        ->assertSeeInOrder([
            'Newest role',
            'Second role',
            'Third role',
            'Oldest role',
        ]);
});

test('a withdrawn application shows a withdrawn badge instead of its stored status', function () {
    $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);
    $someoneElse = User::factory()->candidate()->create();

    $applied = Job::factory()->create([
        'title' => 'Already applied',
        'category' => 'IT',
        'created_at' => now(),
    ]);
    $withdrawnJob = Job::factory()->create([
        'title' => 'Withdrawn role',
        'category' => 'IT',
        'created_at' => now()->subDay(),
    ]);
    $open = Job::factory()->create([
        'title' => 'Still open',
        'category' => 'Marketing',
        'created_at' => now()->subDays(2),
    ]);
    $takenByOther = Job::factory()->create([
        'title' => 'Taken by someone else',
        'category' => 'IT',
        'created_at' => now()->subHour(),
    ]);

    Application::factory()->for($applied)->for($candidate, 'candidate')->create([
        'created_at' => now()->subDays(2),
        'status' => ApplicationStatus::Reviewed,
    ]);
    $withdrawn = Application::factory()
        ->for($withdrawnJob)
        ->for($candidate, 'candidate')
        ->reviewed()
        ->withdrawn()
        ->create([
            'created_at' => now(),
        ]);
    Application::factory()->for($takenByOther)->for($someoneElse, 'candidate')->withdrawn()->create();

    expect($candidate->suggestedJobs()->pluck('title')->all())->toBe([
        'Taken by someone else',
        'Still open',
    ]);

    $response = $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('data-test="suggested-job-'.$takenByOther->id.'"', false)
        ->assertSee('data-test="suggested-job-'.$open->id.'"', false)
        ->assertDontSee('data-test="suggested-job-'.$applied->id.'"', false)
        ->assertDontSee('data-test="suggested-job-'.$withdrawnJob->id.'"', false)
        ->assertSeeInOrder(['Withdrawn role', 'Withdrawn', 'Already applied', 'Reviewed']);

    $status = applicationStatusHtml($response->getContent(), $withdrawn->id);

    expect($status)->toContain('Withdrawn')
        ->and($status)->not->toContain('Reviewed');
});

test('suggested jobs put the preferred category first, then the newest others', function () {
    $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);
    $postedAt = now()->subDays(3);

    Job::factory()->create([
        'title' => 'Older IT role',
        'category' => 'IT',
        'created_at' => $postedAt,
    ]);
    Job::factory()->create([
        'title' => 'Newer IT role',
        'category' => 'IT',
        'created_at' => $postedAt,
    ]);
    $freshMarketing = Job::factory()->create([
        'title' => 'Fresh marketing role',
        'category' => 'Marketing',
        'created_at' => now(),
    ]);
    Job::factory()->create([
        'title' => 'Mid design role',
        'category' => 'Design',
        'created_at' => now()->subDay(),
    ]);
    Job::factory()->create([
        'title' => 'Old finance role',
        'category' => 'Finance',
        'created_at' => now()->subDays(2),
    ]);
    Job::factory()->create([
        'title' => 'Oldest sales role',
        'category' => 'Sales',
        'created_at' => now()->subDays(4),
    ]);

    $titles = [
        'Newer IT role',
        'Older IT role',
        'Fresh marketing role',
        'Mid design role',
        'Old finance role',
    ];

    expect($candidate->suggestedJobs()->pluck('title')->all())->toBe($titles)
        ->and($candidate->suggestedJobs()->first()?->category)->toBe('IT');

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSeeInOrder($titles)
        ->assertDontSee('Oldest sales role')
        ->assertSee('href="'.route('jobs.show', $freshMarketing).'"', false);
});

test('without a preferred category the newest open jobs are suggested', function (?string $category) {
    $candidate = User::factory()->candidate()->create([
        'preferred_category' => $category,
    ]);

    Job::factory()->create([
        'title' => 'Older IT role',
        'category' => 'IT',
        'created_at' => now()->subDays(2),
    ]);
    Job::factory()->create([
        'title' => 'Fresh marketing role',
        'category' => 'Marketing',
        'created_at' => now(),
    ]);

    expect($candidate->suggestedJobs()->pluck('title')->all())->toBe([
        'Fresh marketing role',
        'Older IT role',
    ]);

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Fresh marketing role', 'Older IT role']);
})->with([
    'null' => [null],
    'empty string' => [''],
]);

test('closed and archived jobs are never suggested', function () {
    $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);

    Job::factory()->closed()->create([
        'title' => 'Closed IT role',
        'category' => 'IT',
        'created_at' => now(),
    ]);
    Job::factory()->archived()->create([
        'title' => 'Archived IT role',
        'category' => 'IT',
        'created_at' => now(),
    ]);
    Job::factory()->create([
        'title' => 'Newer marketing role',
        'category' => 'Marketing',
        'created_at' => now()->subHour(),
    ]);
    Job::factory()->create([
        'title' => 'Older finance role',
        'category' => 'Finance',
        'created_at' => now()->subDay(),
    ]);

    expect($candidate->suggestedJobs()->pluck('title')->all())->toBe([
        'Newer marketing role',
        'Older finance role',
    ]);

    $response = $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Newer marketing role', 'Older finance role'])
        ->assertDontSee('Closed IT role')
        ->assertDontSee('Archived IT role')
        ->assertDontSee('No open jobs to suggest.');

    expect(substr_count($response->getContent(), 'data-test="suggested-job-'))->toBe(2);
});

test('five preferred jobs leave no room for a newer job in another category', function () {
    $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);

    foreach (range(1, 5) as $index) {
        Job::factory()->create([
            'title' => "IT role {$index}",
            'category' => 'IT',
            'created_at' => now()->subDays(6 - $index),
        ]);
    }

    Job::factory()->create([
        'title' => 'Fresh marketing role',
        'category' => 'Marketing',
        'created_at' => now(),
    ]);

    $titles = [
        'IT role 5',
        'IT role 4',
        'IT role 3',
        'IT role 2',
        'IT role 1',
    ];

    expect($candidate->suggestedJobs()->pluck('title')->all())->toBe($titles);

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSeeInOrder($titles)
        ->assertDontSee('Fresh marketing role');
});

test('an empty state is shown when no open job matches', function () {
    $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);
    $applied = Job::factory()->create(['title' => 'Applied only', 'category' => 'IT']);

    Job::factory()->closed()->create(['title' => 'Closed only']);
    Job::factory()->archived()->create(['title' => 'Archived only']);
    Application::factory()->for($applied)->for($candidate, 'candidate')->create();

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('data-test="suggestions-empty"', false)
        ->assertSee('No open jobs to suggest.')
        ->assertSee('Applied only')
        ->assertDontSee('Closed only')
        ->assertDontSee('Archived only')
        ->assertDontSee('data-test="suggested-job-'.$applied->id.'"', false);
});

test('recent applications still list closed and archived jobs', function () {
    $candidate = User::factory()->candidate()->create();
    $employer = User::factory()->employer()->create(['company_name' => 'Northwind']);
    $closed = Job::factory()->closed()->for($employer, 'employer')->create(['title' => 'Closed role']);
    $archived = Job::factory()->archived()->for($employer, 'employer')->create(['title' => 'Archived role']);

    Application::factory()->for($closed)->for($candidate, 'candidate')->create([
        'created_at' => now()->subDay(),
    ]);
    Application::factory()->for($archived)->for($candidate, 'candidate')->create([
        'created_at' => now(),
    ]);

    expect($candidate->recentApplications()->every(
        fn (Application $application): bool => $application->relationLoaded('job')
            && $application->job->relationLoaded('employer'),
    ))->toBeTrue();

    $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Archived role', 'Northwind', 'Closed role', 'Northwind'])
        ->assertDontSee('data-test="suggested-job-', false);
});

test('the dashboard eager loads jobs and employers', function () {
    Model::preventLazyLoading();

    try {
        $candidate = User::factory()->candidate()->create(['preferred_category' => 'IT']);

        foreach (range(1, 3) as $index) {
            $employer = User::factory()->employer()->create(['company_name' => "Applied Co {$index}"]);
            $job = Job::factory()->for($employer, 'employer')->create([
                'title' => "Applied role {$index}",
                'category' => 'Finance',
                'created_at' => now()->subDays($index),
            ]);

            Application::factory()->for($job)->for($candidate, 'candidate')->create([
                'created_at' => now()->subDays($index),
            ]);
        }

        foreach (range(1, 5) as $index) {
            $employer = User::factory()->employer()->create(['company_name' => "Suggested Co {$index}"]);

            Job::factory()->for($employer, 'employer')->create([
                'title' => "Suggested role {$index}",
                'category' => $index <= 2 ? 'IT' : 'Design',
                'created_at' => now()->subDays($index),
            ]);
        }

        $suggested = $candidate->suggestedJobs();
        $recent = $candidate->recentApplications();

        expect($suggested)->toHaveCount(5)
            ->and($suggested->every(fn (Job $job): bool => $job->relationLoaded('employer')))->toBeTrue()
            ->and($recent)->toHaveCount(3)
            ->and($recent->every(fn (Application $application): bool => $application->relationLoaded('job')
                && $application->job->relationLoaded('employer')))->toBeTrue();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($candidate)
            ->get(route('candidate.dashboard'))
            ->assertOk()
            ->assertSee('Applied Co 1')
            ->assertSee('Suggested Co 1')
            ->assertSee('Suggested role 1');

        $queries = collect(DB::getQueryLog())->pluck('query');

        // Application jobs, the preferred category, and the fill from other
        // categories. Employers load in two `where id in (...)` queries.
        $userQueries = $queries->filter(fn (string $query): bool => str_contains($query, 'from "users"'));
        $jobQueries = $queries->filter(fn (string $query): bool => str_contains($query, 'from "job_listings"'));

        expect($userQueries)->toHaveCount(2)
            ->and($userQueries->every(fn (string $query): bool => str_contains($query, 'where "users"."id" in (')))->toBeTrue()
            ->and($jobQueries)->toHaveCount(3);
    } finally {
        Model::preventLazyLoading(false);
        DB::disableQueryLog();
    }
});

test('the seeded it candidate sees it jobs first and every application', function () {
    Storage::fake('local');
    $this->seed();

    $candidate = User::query()->where('email', 'ivana@talentconnect.test')->firstOrFail();
    $titles = suggestedJobTitles($candidate);

    $candidate->load('applications.job');

    expect($candidate->applications)->toHaveCount(3)
        ->and($candidate->preferred_category)->toBe('IT')
        ->and($candidate->suggestedJobs()->pluck('title')->all())->toBe($titles)
        ->and($candidate->suggestedJobs()->first()?->category)->toBe('IT')
        ->and($titles)->toHaveCount(5);

    $appliedTitles = $candidate->applications->map(fn (Application $application): string => $application->job->title);

    Model::preventLazyLoading();

    try {
        $response = $this->actingAs($candidate)
            ->get(route('candidate.dashboard'))
            ->assertOk()
            ->assertSee('data-test="application-count">3<', false)
            ->assertSeeInOrder($candidate->recentApplications()->map(
                fn (Application $application): string => $application->job->title,
            )->all())
            ->assertSeeInOrder($titles)
            ->assertSee('Horizon Labs')
            ->assertSee('Vardar Studio')
            ->assertSee('Shortlisted')
            ->assertSee('Reviewed')
            ->assertDontSee('Content Writer')
            ->assertDontSee('UX Designer')
            ->assertDontSee('Coming soon.');

        $appliedTitles->each(function (string $title) use ($response, $candidate): void {
            $job = Job::withTrashed()->where('title', $title)->firstOrFail();

            $response->assertDontSee('data-test="suggested-job-'.$job->id.'"', false);
            expect($candidate->suggestedJobs()->contains('id', $job->id))->toBeFalse();
        });
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('the seeded marketing candidate sees marketing jobs first and a withdrawn badge', function () {
    Storage::fake('local');
    $this->seed();

    $candidate = User::query()->where('email', 'petar@talentconnect.test')->firstOrFail();
    $titles = suggestedJobTitles($candidate);
    $withdrawn = $candidate->applications()->whereNotNull('withdrawn_at')->firstOrFail();

    expect($candidate->applications)->toHaveCount(2)
        ->and($candidate->preferred_category)->toBe('Marketing')
        ->and($candidate->suggestedJobs()->pluck('title')->all())->toBe($titles)
        ->and($candidate->suggestedJobs()->first()?->category)->toBe('Marketing')
        ->and($candidate->suggestedJobs()->contains('id', $withdrawn->job_id))->toBeFalse();

    $response = $this->actingAs($candidate)
        ->get(route('candidate.dashboard'))
        ->assertOk()
        ->assertSee('data-test="application-count">2<', false)
        ->assertSeeInOrder($titles)
        ->assertSeeInOrder([$withdrawn->job->title, 'Withdrawn'])
        ->assertDontSee('data-test="suggested-job-'.$withdrawn->job_id.'"', false);

    $status = applicationStatusHtml($response->getContent(), $withdrawn->id);

    expect($status)->toContain('Withdrawn')
        ->and($status)->not->toContain('New');
});
