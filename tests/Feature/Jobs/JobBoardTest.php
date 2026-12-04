<?php

use App\Enums\EmploymentType;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('open jobs are listed newest first and paginate ten per page', function () {
    foreach (range(1, 11) as $index) {
        Job::factory()->create([
            'title' => sprintf('Role %02d', $index),
            'created_at' => now()->subDays(11 - $index),
        ]);
    }

    $firstPage = $this->get(route('jobs.index'));

    $firstPage->assertOk();
    $firstPage->assertSeeInOrder([
        'Role 11',
        'Role 10',
        'Role 02',
    ]);
    $firstPage->assertDontSee('Role 01');

    $secondPage = $this->get(route('jobs.index', ['page' => 2]));

    $secondPage->assertOk();
    $secondPage->assertSee('Role 01');
    $secondPage->assertDontSee('Role 11');
});

test('category and keyword together narrow the list', function () {
    Job::factory()->create([
        'title' => 'PHP Developer',
        'category' => 'IT',
        'description' => 'Backend services',
    ]);
    Job::factory()->create([
        'title' => 'PHP Copywriter',
        'category' => 'Marketing',
        'description' => 'Write PHP articles',
    ]);
    Job::factory()->create([
        'title' => 'Interface Designer',
        'category' => 'IT',
        'description' => 'Design systems',
    ]);

    $this->get(route('jobs.index', [
        'keyword' => 'PHP',
        'category' => 'IT',
    ]))
        ->assertOk()
        ->assertSee('PHP Developer')
        ->assertDontSee('PHP Copywriter')
        ->assertDontSee('Interface Designer');
});

test('keyword search matches the description', function () {
    Job::factory()->create([
        'title' => 'Platform engineer',
        'description' => 'You will use Laravel daily.',
        'category' => 'IT',
    ]);
    Job::factory()->create([
        'title' => 'Accountant',
        'description' => 'Close the monthly books.',
        'category' => 'Finance',
    ]);

    $this->get(route('jobs.index', ['keyword' => 'laravel']))
        ->assertOk()
        ->assertSee('Platform engineer')
        ->assertDontSee('Accountant');
});

test('location filter matches part of the location', function () {
    Job::factory()->create(['title' => 'Skopje role', 'location' => 'Skopje']);
    Job::factory()->create(['title' => 'Ohrid role', 'location' => 'Ohrid']);

    $this->get(route('jobs.index', ['location' => 'skop']))
        ->assertOk()
        ->assertSee('Skopje role')
        ->assertDontSee('Ohrid role');
});

test('pagination keeps the active filters', function () {
    foreach (range(1, 11) as $index) {
        Job::factory()->create([
            'title' => sprintf('Widget IT %02d', $index),
            'category' => 'IT',
            'description' => 'Widget work',
            'created_at' => now()->subDays(11 - $index),
        ]);
    }

    Job::factory()->create([
        'title' => 'Widget marketing role',
        'category' => 'Marketing',
        'description' => 'Widget campaign',
        'created_at' => now(),
    ]);
    Job::factory()->create([
        'title' => 'Unrelated IT role',
        'category' => 'IT',
        'description' => 'Nothing similar',
    ]);

    $this->get(route('jobs.index', [
        'keyword' => 'Widget',
        'category' => 'IT',
        'page' => 2,
    ]))
        ->assertOk()
        ->assertSee('Widget IT 01')
        ->assertDontSee('Widget IT 11')
        ->assertDontSee('Widget marketing role')
        ->assertDontSee('Unrelated IT role');
});

test('changing a filter returns to the first page', function () {
    Livewire::withQueryParams([
        'keyword' => 'Widget',
        'page' => 2,
    ])->test('pages::jobs.index')
        ->set('location', 'Skopje')
        ->assertSet('paginators.page', 1);
});

test('closed and archived jobs are hidden from the list', function () {
    Job::factory()->create(['title' => 'Open role']);
    Job::factory()->closed()->create(['title' => 'Closed role']);
    Job::factory()->archived()->create(['title' => 'Archived role']);

    $this->get(route('jobs.index'))
        ->assertOk()
        ->assertSee('Open role')
        ->assertDontSee('Closed role')
        ->assertDontSee('Archived role');
});

test('the board explains when no open jobs match', function () {
    Job::factory()->closed()->create(['title' => 'Closed only']);

    $this->get(route('jobs.index'))
        ->assertOk()
        ->assertSee('No open jobs match your search.')
        ->assertDontSee('Closed only');
});

test('the job list eager loads employers', function () {
    Model::preventLazyLoading();

    try {
        $first = User::factory()->employer()->create(['company_name' => 'Northwind']);
        $second = User::factory()->employer()->create(['company_name' => 'Contoso']);
        $third = User::factory()->employer()->create([
            'name' => 'Solo Owner',
            'company_name' => null,
        ]);

        Job::factory()->for($first, 'employer')->create();
        Job::factory()->for($second, 'employer')->create();
        Job::factory()->for($third, 'employer')->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Northwind')
            ->assertSee('Contoso')
            ->assertSee('Solo Owner');

        $userQueries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $query): bool => str_contains($query, 'users'))
            ->count();

        expect($userQueries)->toBe(1);
    } finally {
        Model::preventLazyLoading(false);
        DB::disableQueryLog();
    }
});

test('the detail page shows the posting and falls back to the employer name', function () {
    $employer = User::factory()->employer()->create([
        'name' => 'Grace Hopper',
        'company_name' => null,
    ]);

    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Compiler engineer',
        'description' => "Build languages.\nShip them.",
        'location' => 'Remote',
        'category' => 'IT',
        'employment_type' => EmploymentType::Contract,
        'salary' => null,
        'created_at' => '2026-03-15 12:00:00',
    ]);

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Compiler engineer')
        ->assertSee('Grace Hopper')
        ->assertSee('Remote')
        ->assertSee('IT')
        ->assertSee('Contract')
        ->assertSee('Not listed')
        ->assertSee('Build languages.')
        ->assertSee('Ship them.')
        ->assertSee($job->created_at->toFormattedDateString())
        ->assertSee('Log in to apply')
        ->assertSee(route('login'), false)
        ->assertDontSee('data-test="edit-job"', false)
        ->assertSee($job->title.' - '.config('app.name'), false);
});

test('the detail page prefers the company name', function () {
    $employer = User::factory()->employer()->create([
        'name' => 'Ada Lovelace',
        'company_name' => 'Analytical Engines',
    ]);

    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Backend engineer',
        'salary' => '40.000–60.000 MKD',
        'employment_type' => EmploymentType::FullTime,
    ]);

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Analytical Engines')
        ->assertDontSee('Ada Lovelace')
        ->assertSee('40.000–60.000 MKD')
        ->assertSee('Full time');
});

test('a blank company name falls back to the employer name', function () {
    $employer = User::factory()->employer()->create([
        'name' => 'Katherine Johnson',
        'company_name' => '   ',
    ]);

    $job = Job::factory()->for($employer, 'employer')->create([
        'title' => 'Trajectory analyst',
    ]);

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Katherine Johnson');
});

test('a guest increments the view count on every detail page load', function () {
    $job = Job::factory()->create(['views' => 3]);

    $this->get(route('jobs.show', $job))->assertOk();
    $this->get(route('jobs.show', $job))->assertOk();

    expect($job->refresh()->views)->toBe(5);
});

test('a candidate increments the view count and does not see the guest apply link', function () {
    $job = Job::factory()->create(['views' => 0]);

    $this->actingAs(User::factory()->candidate()->create())
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertDontSee('Log in to apply')
        ->assertDontSee('data-test="edit-job"', false);

    expect($job->refresh()->views)->toBe(1);
});

test('the owning employer does not increment the view count', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create([
        'views' => 4,
        'title' => 'Owned role',
        'description' => 'A posting for this employer.',
    ]);

    $this->actingAs($employer)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertDontSee('Log in to apply')
        ->assertSee('data-test="edit-job"', false)
        ->assertSee(route('employer.jobs.edit', $job), false);

    expect($job->refresh()->views)->toBe(4);
});

test('another employer does not increment the view count', function () {
    $job = Job::factory()->create([
        'views' => 2,
        'title' => 'Someone else role',
        'description' => 'Not yours.',
    ]);

    $this->actingAs(User::factory()->employer()->create())
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertDontSee('Log in to apply')
        ->assertDontSee('data-test="edit-job"', false);

    expect($job->refresh()->views)->toBe(2);
});

test('closed and archived jobs return not found and do not increment views', function () {
    $closed = Job::factory()->closed()->create(['title' => 'Closed role', 'views' => 6]);
    $archived = Job::factory()->archived()->create(['title' => 'Archived role', 'views' => 7]);

    $this->get(route('jobs.show', $closed))->assertNotFound();
    $this->get(route('jobs.show', $archived))->assertNotFound();

    expect($closed->refresh()->views)->toBe(6)
        ->and($archived->refresh()->views)->toBe(7);
});

test('a missing job returns not found', function () {
    $this->get(route('jobs.show', 9999))->assertNotFound();
});
