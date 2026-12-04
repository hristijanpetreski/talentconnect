<?php

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->seed();
});

test('the demo seeds two employers and three verified candidates', function () {
    expect(User::query()->count())->toBe(5)
        ->and(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();

    $employer1 = User::query()->where('email', 'employer1@talentconnect.test')->firstOrFail();
    $employer2 = User::query()->where('email', 'employer2@talentconnect.test')->firstOrFail();

    expect($employer1->name)->toBe('Elena Kostova')
        ->and($employer1->isEmployer())->toBeTrue()
        ->and($employer1->company_name)->toBe('Horizon Labs')
        ->and($employer1->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $employer1->password))->toBeTrue()
        ->and($employer1->phone)->toBeNull()
        ->and($employer1->preferred_category)->toBeNull()
        ->and($employer1->cv)->toBeNull()
        ->and($employer2->name)->toBe('Marko Nikolov')
        ->and($employer2->isEmployer())->toBeTrue()
        ->and($employer2->company_name)->toBe('Vardar Studio')
        ->and($employer2->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $employer2->password))->toBeTrue();

    $candidate1 = User::query()->where('email', 'candidate1@talentconnect.test')->firstOrFail();
    $candidate2 = User::query()->where('email', 'candidate2@talentconnect.test')->firstOrFail();
    $candidate3 = User::query()->where('email', 'candidate3@talentconnect.test')->firstOrFail();

    expect($candidate1->name)->toBe('Ivana Trajkovska')
        ->and($candidate1->isCandidate())->toBeTrue()
        ->and($candidate1->phone)->toBe('+389 70 100 001')
        ->and($candidate1->preferred_category)->toBe('IT')
        ->and($candidate1->company_name)->toBeNull()
        ->and($candidate1->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $candidate1->password))->toBeTrue()
        ->and($candidate2->isCandidate())->toBeTrue()
        ->and($candidate2->phone)->toBe('+389 70 100 002')
        ->and($candidate2->preferred_category)->toBe('Marketing')
        ->and($candidate2->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $candidate2->password))->toBeTrue()
        ->and($candidate3->isCandidate())->toBeTrue()
        ->and($candidate3->phone)->toBe('+389 70 100 003')
        ->and($candidate3->preferred_category)->toBe('Design')
        ->and($candidate3->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $candidate3->password))->toBeTrue();
});

test('the demo seeds fifteen jobs with two closed and one archived', function () {
    $employer1 = User::query()->where('email', 'employer1@talentconnect.test')->firstOrFail();
    $employer2 = User::query()->where('email', 'employer2@talentconnect.test')->firstOrFail();

    expect(Job::withTrashed()->count())->toBe(15)
        ->and(Job::open()->count())->toBe(12)
        ->and(Job::query()->whereNotNull('closed_at')->count())->toBe(2)
        ->and(Job::onlyTrashed()->count())->toBe(1)
        ->and(Job::onlyTrashed()->whereNotNull('closed_at')->count())->toBe(0)
        ->and($employer1->jobs()->withTrashed()->count())->toBe(10)
        ->and($employer2->jobs()->withTrashed()->count())->toBe(5);

    $jobs = Job::withTrashed()->get();
    $views = $jobs->pluck('views');

    expect($jobs->pluck('category')->unique()->sort()->values()->all())
        ->toEqualCanonicalizing(config('talentconnect.categories'))
        ->and($jobs->pluck('location')->unique()->count())->toBeGreaterThan(1)
        ->and($jobs->pluck('employment_type')->unique()->values()->all())
        ->toEqualCanonicalizing(EmploymentType::cases())
        ->and($views->unique()->count())->toBeGreaterThan(1)
        ->and($views->contains(0))->toBeTrue()
        ->and($views->contains(fn (int $count): bool => $count > 0))->toBeTrue();
});

test('applications include every status with one rejected and one withdrawn', function () {
    expect(Application::query()->count())->toBe(6)
        ->and(Application::query()->where('status', ApplicationStatus::New)->count())->toBe(3)
        ->and(Application::query()->where('status', ApplicationStatus::Reviewed)->count())->toBe(1)
        ->and(Application::query()->where('status', ApplicationStatus::Shortlisted)->count())->toBe(1)
        ->and(Application::query()->where('status', ApplicationStatus::Rejected)->count())->toBe(1)
        ->and(Application::query()->whereNotNull('withdrawn_at')->count())->toBe(1);

    $rejected = Application::query()->where('status', ApplicationStatus::Rejected)->firstOrFail();
    $withdrawn = Application::query()->whereNotNull('withdrawn_at')->firstOrFail();

    expect($rejected->is($withdrawn))->toBeFalse()
        ->and($rejected->withdrawn_at)->toBeNull()
        ->and($withdrawn->status)->toBe(ApplicationStatus::New)
        ->and($withdrawn->job->trashed())->toBeFalse();

    $candidates = User::query()->where('email', 'like', 'candidate%@talentconnect.test')->get();

    expect($candidates)->toHaveCount(3);

    $candidates->each(function (User $candidate): void {
        expect($candidate->applications)->not->toBeEmpty();
    });
});

test('each candidate and application stores its own copy of the sample cv', function () {
    $sample = file_get_contents(database_path('seeders/files/sample-cv.pdf'));

    expect($sample)->toBeString()
        ->and($sample)->toStartWith('%PDF-');

    expect(Cv::query()->count())->toBe(3);

    $paths = [];

    User::query()->where('email', 'like', 'candidate%@talentconnect.test')->get()->each(function (User $candidate) use ($sample, &$paths): void {
        $cv = $candidate->cv;

        expect($cv)->not->toBeNull();

        expect($cv->original_name)->toBe('sample-cv.pdf')
            ->and($cv->path)->toStartWith('cvs/')
            ->and($cv->path)->toEndWith('.pdf')
            ->and($cv->size)->toBe(strlen($sample))
            ->and(Storage::disk('local')->exists($cv->path))->toBeTrue()
            ->and(Storage::disk('local')->get($cv->path))->toBe($sample)
            ->and(Storage::disk('local')->size($cv->path))->toBe($cv->size);

        $paths[] = $cv->path;
    });

    $applications = Application::query()->with('candidate.cv')->get();

    expect($applications)->toHaveCount(6);

    $applications->each(function (Application $application) use ($sample, &$paths): void {
        expect($application->cv_path)->toStartWith('applications/')
            ->and($application->cv_path)->toEndWith('.pdf')
            ->and($application->cv_path)->not->toBe($application->candidate->cv?->path)
            ->and(Storage::disk('local')->exists($application->cv_path))->toBeTrue()
            ->and(Storage::disk('local')->get($application->cv_path))->toBe($sample);

        $paths[] = $application->cv_path;
    });

    expect(collect($paths)->unique())->toHaveCount(9);
});
