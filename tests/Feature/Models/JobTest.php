<?php

use App\Enums\EmploymentType;
use App\Models\Job;
use App\Models\User;
use Carbon\CarbonImmutable;

test('jobs use the job listings table and cast their attributes', function () {
    $job = Job::factory()->create([
        'title' => 'Backend Engineer',
        'category' => 'IT',
        'employment_type' => EmploymentType::FullTime,
        'salary' => '40.000–60.000 MKD',
        'views' => 4,
    ]);

    expect($job->getTable())->toBe('job_listings')
        ->and($job->fresh()?->employment_type)->toBe(EmploymentType::FullTime)
        ->and($job->getRawOriginal('employment_type'))->toBe('full_time')
        ->and($job->fresh()?->views)->toBe(4)
        ->and($job->fresh()?->salary)->toBe('40.000–60.000 MKD')
        ->and($job->fresh()?->category)->toBe('IT')
        ->and($job->fresh()?->closed_at)->toBeNull();
});

test('a new job belongs to an employer', function () {
    $job = Job::factory()->create();

    expect($job->employer)->toBeInstanceOf(User::class)
        ->and($job->employer->isEmployer())->toBeTrue()
        ->and($job->employer->jobs->first()?->is($job))->toBeTrue()
        ->and($job->category)->toBeIn(config('talentconnect.categories'))
        ->and($job->employment_type)->toBeInstanceOf(EmploymentType::class);
});

test('factory jobs are open unless a state says otherwise', function () {
    $job = Job::factory()->create();

    expect($job->closed_at)->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and($job->isOpen())->toBeTrue()
        ->and(Job::open()->whereKey($job->id)->exists())->toBeTrue();
});

test('the open scope hides closed and archived jobs', function () {
    $open = Job::factory()->open()->create();
    Job::factory()->closed()->create();
    Job::factory()->archived()->create();

    expect(Job::open()->pluck('id')->all())->toBe([$open->id])
        ->and(Job::withTrashed()->open()->pluck('id')->all())->toBe([$open->id]);
});

test('closed jobs stay queryable and leave the open scope', function () {
    $job = Job::factory()->closed()->create();

    expect($job->closed_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($job->trashed())->toBeFalse()
        ->and($job->isOpen())->toBeFalse()
        ->and(Job::query()->whereKey($job->id)->exists())->toBeTrue()
        ->and(Job::open()->whereKey($job->id)->exists())->toBeFalse();
});

test('the open factory state clears a closed timestamp', function () {
    $job = Job::factory()->closed()->open()->create();

    expect($job->closed_at)->toBeNull()
        ->and($job->trashed())->toBeFalse()
        ->and(Job::open()->whereKey($job->id)->exists())->toBeTrue();
});

test('archived jobs are soft deleted', function () {
    $job = Job::factory()->archived()->create();

    expect($job->trashed())->toBeTrue()
        ->and($job->isOpen())->toBeFalse()
        ->and(Job::query()->whereKey($job->id)->exists())->toBeFalse()
        ->and(Job::withTrashed()->whereKey($job->id)->exists())->toBeTrue()
        ->and(Job::open()->whereKey($job->id)->exists())->toBeFalse();
});

test('archiving keeps an existing closed timestamp', function () {
    $job = Job::factory()->closed()->archived()->create();

    expect($job->trashed())->toBeTrue()
        ->and($job->closed_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and(Job::withTrashed()->open()->whereKey($job->id)->exists())->toBeFalse();
});

test('job mass assignment covers the columns the app writes', function () {
    $job = new Job;

    expect($job->isFillable('user_id'))->toBeTrue()
        ->and($job->isFillable('title'))->toBeTrue()
        ->and($job->isFillable('description'))->toBeTrue()
        ->and($job->isFillable('location'))->toBeTrue()
        ->and($job->isFillable('category'))->toBeTrue()
        ->and($job->isFillable('employment_type'))->toBeTrue()
        ->and($job->isFillable('salary'))->toBeTrue()
        ->and($job->isFillable('views'))->toBeTrue()
        ->and($job->isFillable('closed_at'))->toBeTrue()
        ->and($job->isFillable('deleted_at'))->toBeFalse()
        ->and($job->isFillable('id'))->toBeFalse();
});
