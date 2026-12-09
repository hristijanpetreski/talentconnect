<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use Carbon\CarbonImmutable;

test('an application belongs to the job and the candidate', function () {
    $application = Application::factory()->create();

    expect($application->job)->toBeInstanceOf(Job::class)
        ->and($application->candidate->isCandidate())->toBeTrue()
        ->and($application->job->employer->isEmployer())->toBeTrue()
        ->and($application->job->applications->first()?->is($application))->toBeTrue()
        ->and($application->candidate->applications->first()?->is($application))->toBeTrue()
        ->and($application->getTable())->toBe('applications');
});

test('application status is cast to the enum and stored as a string', function () {
    $application = Application::factory()->create([
        'status' => ApplicationStatus::Reviewed,
        'cover_letter' => 'I would like to apply.',
    ]);

    expect($application->status)->toBe(ApplicationStatus::Reviewed)
        ->and($application->getRawOriginal('status'))->toBe('reviewed')
        ->and($application->fresh()?->status)->toBe(ApplicationStatus::Reviewed)
        ->and($application->fresh()?->cover_letter)->toBe('I would like to apply.')
        ->and($application->withdrawn_at)->toBeNull();
});

test('status factory states persist each application status', function (string $state, ApplicationStatus $status) {
    $application = Application::factory()->{$state}()->create();

    expect($application->fresh()?->status)->toBe($status)
        ->and($application->getRawOriginal('status'))->toBe($status->value)
        ->and($application->withdrawn_at)->toBeNull();
})->with([
    'reviewed' => ['reviewed', ApplicationStatus::Reviewed],
    'shortlisted' => ['shortlisted', ApplicationStatus::Shortlisted],
    'rejected' => ['rejected', ApplicationStatus::Rejected],
]);

test('new applications are not withdrawn', function () {
    $application = Application::factory()->create();

    expect($application->status)->toBe(ApplicationStatus::New)
        ->and($application->getRawOriginal('status'))->toBe('new')
        ->and($application->withdrawn_at)->toBeNull()
        ->and($application->isWithdrawn())->toBeFalse();
});

test('withdrawn applications keep their status and set withdrawn_at', function () {
    $application = Application::factory()->rejected()->withdrawn()->create();

    expect($application->status)->toBe(ApplicationStatus::Rejected)
        ->and($application->isWithdrawn())->toBeTrue()
        ->and($application->withdrawn_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($application->fresh()?->withdrawn_at)->not->toBeNull()
        ->and($application->job->applications()->whereKey($application->id)->exists())->toBeTrue();
});

test('an application still belongs to an archived job', function () {
    $job = Job::factory()->archived()->create(['title' => 'Archived role']);
    $application = Application::factory()->for($job)->create();

    expect($application->fresh()?->job?->title)->toBe('Archived role')
        ->and($application->job?->trashed())->toBeTrue();
});

test('ofStatus matches the stored status and still includes withdrawn rows', function () {
    $new = Application::factory()->create();
    $withdrawnNew = Application::factory()->withdrawn()->create();
    $reviewed = Application::factory()->reviewed()->create();

    expect(Application::query()->ofStatus(ApplicationStatus::New)->pluck('id')->all())
        ->toEqualCanonicalizing([$new->id, $withdrawnNew->id])
        ->and(Application::query()->ofStatus(ApplicationStatus::Reviewed)->pluck('id')->all())
        ->toEqualCanonicalizing([$reviewed->id]);
});

test('only a rejected application cannot be withdrawn', function () {
    expect(Application::factory()->create()->canBeWithdrawn())->toBeTrue()
        ->and(Application::factory()->reviewed()->create()->canBeWithdrawn())->toBeTrue()
        ->and(Application::factory()->withdrawn()->create()->canBeWithdrawn())->toBeTrue()
        ->and(Application::factory()->rejected()->create()->canBeWithdrawn())->toBeFalse()
        ->and(Application::factory()->rejected()->withdrawn()->create()->canBeWithdrawn())->toBeFalse();
});

test('application columns are fillable except the primary key', function () {
    $application = new Application;

    expect($application->isFillable('job_id'))->toBeTrue()
        ->and($application->isFillable('user_id'))->toBeTrue()
        ->and($application->isFillable('cv_path'))->toBeTrue()
        ->and($application->isFillable('original_name'))->toBeTrue()
        ->and($application->isFillable('cover_letter'))->toBeTrue()
        ->and($application->isFillable('status'))->toBeTrue()
        ->and($application->isFillable('withdrawn_at'))->toBeTrue()
        ->and($application->isFillable('id'))->toBeFalse();
});
