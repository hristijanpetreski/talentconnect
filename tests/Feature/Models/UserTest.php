<?php

use App\Enums\Role;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;

test('an employer owns their job listings', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create();
    $archived = Job::factory()->for($employer, 'employer')->archived()->create();

    expect($employer->isEmployer())->toBeTrue()
        ->and($employer->isCandidate())->toBeFalse()
        ->and($job->employer->is($employer))->toBeTrue()
        ->and($employer->jobs()->pluck('id')->all())->toBe([$job->id])
        ->and($employer->jobs()->withTrashed()->pluck('id')->all())->toEqualCanonicalizing([
            $job->id,
            $archived->id,
        ]);
});

test('a candidate owns their applications and current cv', function () {
    $candidate = User::factory()->candidate()->create();
    $cv = Cv::factory()->for($candidate, 'candidate')->create();
    $application = Application::factory()->for($candidate, 'candidate')->create();

    expect($candidate->isCandidate())->toBeTrue()
        ->and($candidate->isEmployer())->toBeFalse()
        ->and($candidate->cv?->is($cv))->toBeTrue()
        ->and($cv->candidate->is($candidate))->toBeTrue()
        ->and($candidate->applications()->pluck('id')->all())->toBe([$application->id])
        ->and($application->candidate->is($candidate))->toBeTrue();
});

test('the default factory user is a candidate', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(Role::Candidate)
        ->and($user->isCandidate())->toBeTrue()
        ->and($user->isEmployer())->toBeFalse();
});
