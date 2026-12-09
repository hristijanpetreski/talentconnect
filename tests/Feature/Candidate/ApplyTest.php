<?php

use App\Enums\ApplicationStatus;
use App\Mail\ApplicationReceived;
use App\Mail\NewApplicationForJob;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\MailFake;

/**
 * Put a private CV on the faked local disk and attach it to the candidate.
 */
function giveCandidateACv(User $candidate, string $contents = '%PDF-1.4 original'): Cv
{
    $path = 'cvs/'.Str::uuid()->toString().'.pdf';

    Storage::disk('local')->put($path, $contents);

    return Cv::factory()->for($candidate, 'candidate')->create([
        'path' => $path,
        'original_name' => 'cv.pdf',
        'size' => strlen($contents),
    ]);
}

/**
 * Paths of apply-time CV copies on the private disk.
 *
 * @return Collection<int, string>
 */
function applicationCopies(): Collection
{
    return collect(Storage::disk('local')->allFiles())
        ->filter(fn (string $path): bool => str_starts_with($path, 'applications/'))
        ->values();
}

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
});

test('the job detail page shows each audience state', function () {
    $employer = User::factory()->employer()->create(['company_name' => 'Northwind']);
    $job = Job::factory()->for($employer, 'employer')->create(['title' => 'Backend Developer']);
    $withoutCv = User::factory()->candidate()->create();
    $withCv = User::factory()->candidate()->create();
    giveCandidateACv($withCv);
    $applied = User::factory()->candidate()->create();
    giveCandidateACv($applied);
    $application = Application::factory()
        ->for($job)
        ->for($applied, 'candidate')
        ->create(['created_at' => '2026-04-02 09:00:00']);

    $this->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Log in to apply')
        ->assertSee(route('login'), false)
        ->assertSee('data-test="login-to-apply"', false)
        ->assertDontSee('data-test="apply-form"', false)
        ->assertDontSee('data-test="apply-link"', false);

    $this->actingAs($withoutCv)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Upload a CV on your profile before you apply.')
        ->assertSee(route('profile.edit'), false)
        ->assertSee('data-test="apply-link"', false)
        ->assertDontSee('Log in to apply')
        ->assertDontSee('data-test="apply-form"', false)
        ->assertDontSee('You applied on');

    $this->actingAs($withCv)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('data-test="apply-form"', false)
        ->assertSee(route('applications.store', $job), false)
        ->assertSee('Cover letter')
        ->assertSee('Optional.')
        ->assertDontSee('Log in to apply')
        ->assertDontSee('Upload a CV on your profile before you apply.')
        ->assertDontSee('You applied on');

    $this->actingAs($applied)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('You applied on '.$application->created_at->toFormattedDateString())
        ->assertSee('data-test="already-applied"', false)
        ->assertDontSee('data-test="apply-form"', false)
        ->assertDontSee('data-test="apply-link"', false)
        ->assertDontSee('Log in to apply');

    $this->actingAs($employer)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertDontSee('data-test="apply-panel"', false)
        ->assertDontSee('data-test="apply-form"', false)
        ->assertDontSee('Log in to apply')
        ->assertDontSee('You applied on')
        ->assertDontSee('Upload a CV on your profile before you apply.')
        ->assertSee('data-test="edit-job"', false);

    $this->actingAs(User::factory()->employer()->create())
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertDontSee('data-test="apply-panel"', false)
        ->assertDontSee('data-test="edit-job"', false);
});

test('a candidate with a cv can apply', function () {
    $job = Job::factory()->create(['title' => 'Backend Developer']);
    $candidate = User::factory()->candidate()->create();
    $cv = giveCandidateACv($candidate, '%PDF-1.4 original');

    $response = $this->actingAs($candidate)
        ->post(route('applications.store', $job), [
            'cover_letter' => 'I would like to join the team.',
        ]);

    $response->assertRedirect(route('jobs.show', $job))
        ->assertSessionHas('status', 'Application sent.');

    $application = Application::query()->sole();

    expect($application->job_id)->toBe($job->id)
        ->and($application->user_id)->toBe($candidate->id)
        ->and($application->cover_letter)->toBe('I would like to join the team.')
        ->and($application->status)->toBe(ApplicationStatus::New)
        ->and($application->withdrawn_at)->toBeNull()
        ->and($application->cv_path)->toMatch('/^applications\/[0-9a-fA-F-]{36}\.pdf$/')
        ->and($application->original_name)->toBe('cv.pdf')
        ->and($application->cv_path)->not->toBe($cv->path)
        ->and(Storage::disk('local')->get($application->cv_path))->toBe('%PDF-1.4 original')
        ->and(Storage::disk('local')->get($cv->path))->toBe('%PDF-1.4 original');

    $this->actingAs($candidate)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Application sent.')
        ->assertSee('You applied on '.$application->created_at->toFormattedDateString())
        ->assertDontSee('data-test="apply-form"', false);
});

test('a later cv replace does not change the application copy', function () {
    $job = Job::factory()->create();
    $candidate = User::factory()->candidate()->create();
    $cv = giveCandidateACv($candidate, '%PDF-1.4 original');

    $this->actingAs($candidate)->post(route('applications.store', $job))->assertRedirect();

    $application = Application::query()->sole();
    $copiedPath = $application->cv_path;

    $replacement = 'cvs/'.Str::uuid()->toString().'.pdf';
    Storage::disk('local')->put($replacement, '%PDF-1.4 replacement');
    $cv->update([
        'path' => $replacement,
        'original_name' => 'replacement.pdf',
        'size' => strlen('%PDF-1.4 replacement'),
    ]);

    expect($application->refresh()->cv_path)->toBe($copiedPath)
        ->and($application->original_name)->toBe('cv.pdf')
        ->and(Storage::disk('local')->get($copiedPath))->toBe('%PDF-1.4 original')
        ->and(Storage::disk('local')->get($cv->path))->toBe('%PDF-1.4 replacement')
        ->and($cv->original_name)->toBe('replacement.pdf');
});

test('the cover letter is optional and a blank one is stored as null', function () {
    $candidate = User::factory()->candidate()->create();
    giveCandidateACv($candidate);
    $first = Job::factory()->create();
    $second = Job::factory()->create();

    $this->actingAs($candidate)->post(route('applications.store', $first))->assertRedirect();
    $this->actingAs($candidate)
        ->post(route('applications.store', $second), ['cover_letter' => '   '])
        ->assertRedirect();

    expect(Application::query()->where('job_id', $first->id)->sole()->cover_letter)->toBeNull()
        ->and(Application::query()->where('job_id', $second->id)->sole()->cover_letter)->toBeNull();
});

test('a cover letter over 5000 characters is rejected and creates nothing', function () {
    $candidate = User::factory()->candidate()->create();
    giveCandidateACv($candidate);
    $job = Job::factory()->create();

    $this->actingAs($candidate)
        ->from(route('jobs.show', $job))
        ->post(route('applications.store', $job), [
            'cover_letter' => str_repeat('a', 5001),
        ])
        ->assertRedirect(route('jobs.show', $job))
        ->assertInvalid(['cover_letter' => 'The cover letter must not be longer than 5000 characters.']);

    expect(Application::query()->count())->toBe(0)
        ->and(applicationCopies())->toBeEmpty();
});

test('a second apply to the same job is a validation error, including after withdrawal', function () {
    $job = Job::factory()->create();
    $candidate = User::factory()->candidate()->create();
    $other = User::factory()->candidate()->create();
    giveCandidateACv($candidate, '%PDF-1.4 original');
    giveCandidateACv($other, '%PDF-1.4 other');

    $this->actingAs($candidate)
        ->post(route('applications.store', $job), ['cover_letter' => 'First'])
        ->assertRedirect();

    $this->actingAs($other)
        ->post(route('applications.store', $job), ['cover_letter' => 'Mine too'])
        ->assertRedirect();

    $this->actingAs($candidate)
        ->from(route('jobs.show', $job))
        ->post(route('applications.store', $job), ['cover_letter' => 'Again'])
        ->assertRedirect(route('jobs.show', $job))
        ->assertInvalid(['job_id' => 'You have already applied for this job.']);

    $application = Application::query()->where('user_id', $candidate->id)->sole();

    $this->actingAs($candidate)
        ->patch(route('applications.withdraw', $application))
        ->assertRedirect(route('applications.mine'));

    $this->actingAs($candidate)
        ->from(route('jobs.show', $job))
        ->post(route('applications.store', $job))
        ->assertInvalid(['job_id' => 'You have already applied for this job.']);

    expect(Application::query()->count())->toBe(2)
        ->and(Application::query()->where('user_id', $candidate->id)->count())->toBe(1)
        ->and($application->refresh()->withdrawn_at)->not->toBeNull()
        ->and($application->cover_letter)->toBe('First')
        ->and(applicationCopies())->toHaveCount(2);

    $this->actingAs($candidate)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('You applied on')
        ->assertDontSee('data-test="apply-form"', false);
});

test('a direct apply to a closed or archived job creates no application', function () {
    $candidate = User::factory()->candidate()->create();
    giveCandidateACv($candidate);
    $closed = Job::factory()->closed()->create();
    $archived = Job::factory()->archived()->create();

    $this->actingAs($candidate)
        ->post(route('applications.store', $closed), ['cover_letter' => 'Still interested'])
        ->assertInvalid(['job_id' => 'This job is not accepting applications.']);

    $this->actingAs($candidate)
        ->post(route('applications.store', $archived), ['cover_letter' => 'Still interested'])
        ->assertNotFound();

    expect(Application::query()->count())->toBe(0)
        ->and(applicationCopies())->toBeEmpty();
});

test('apply requires a stored cv file', function () {
    $job = Job::factory()->create();
    $withoutRow = User::factory()->candidate()->create();
    $missingFile = User::factory()->candidate()->create();
    Cv::factory()->for($missingFile, 'candidate')->create([
        'path' => 'cvs/missing.pdf',
    ]);

    $this->actingAs($withoutRow)
        ->from(route('jobs.show', $job))
        ->post(route('applications.store', $job), ['cover_letter' => 'Hello'])
        ->assertRedirect(route('jobs.show', $job))
        ->assertInvalid(['cv' => 'Upload a CV on your profile before you apply.']);

    $this->actingAs($missingFile)
        ->post(route('applications.store', $job))
        ->assertInvalid(['cv' => 'Upload a CV on your profile before you apply.']);

    expect(Application::query()->count())->toBe(0)
        ->and(applicationCopies())->toBeEmpty();
});

test('guests employers and unverified candidates cannot apply', function () {
    $job = Job::factory()->create();
    $candidate = User::factory()->candidate()->create();
    giveCandidateACv($candidate);

    $this->post(route('applications.store', $job))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->employer()->create())
        ->post(route('applications.store', $job))
        ->assertForbidden();

    $this->actingAs(User::factory()->unverified()->candidate()->create())
        ->post(route('applications.store', $job))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($candidate)
        ->post('/jobs/9999/apply')
        ->assertNotFound();

    expect(Application::query()->count())->toBe(0)
        ->and(applicationCopies())->toBeEmpty();
});

test('the apply route is throttled', function () {
    $route = Route::getRoutes()->getByName('applications.store');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('jobs/{job}/apply')
        ->and($route->methods())->toContain('POST')
        ->and($route->middleware())->toContain('throttle:10,1')
        ->and($route->middleware())->toContain('role:candidate');

    $job = Job::factory()->create();

    $this->actingAs(User::factory()->candidate()->create());

    foreach (range(1, 10) as $attempt) {
        $this->post(route('applications.store', $job))->assertRedirect();
    }

    $this->post(route('applications.store', $job))->assertTooManyRequests();

    expect(Application::query()->count())->toBe(0);
});

test('applying sends the received and new application emails to the right people', function (array $employer, string $company) {
    $owner = User::factory()->employer()->create($employer);
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend Developer']);
    $candidate = User::factory()->candidate()->create(['name' => 'Ivana Trajkovska']);
    giveCandidateACv($candidate);

    $this->actingAs($candidate)
        ->post(route('applications.store', $job), [
            'cover_letter' => 'I would like to join the team.',
        ])
        ->assertRedirect(route('jobs.show', $job))
        ->assertSessionHas('status', 'Application sent.');

    $application = Application::query()->sole();
    $received = "We received your application for {$job->title} at {$company}.";
    $notice = "{$candidate->name} applied for {$job->title}.";
    $applicationUrl = route('employer.applications.show', $application);

    Mail::assertSent(ApplicationReceived::class, $candidate->email);
    Mail::assertNotSent(ApplicationReceived::class, $owner->email);
    Mail::assertSent(NewApplicationForJob::class, $owner->email);
    Mail::assertNotSent(NewApplicationForJob::class, $candidate->email);
    Mail::assertSentCount(2);
    Mail::assertNothingQueued();

    Mail::assertSent(ApplicationReceived::class, function (ApplicationReceived $mail) use ($received): bool {
        $mail->assertHasSubject($received)
            ->assertSeeInHtml($received);

        return true;
    });

    Mail::assertSent(NewApplicationForJob::class, function (NewApplicationForJob $mail) use ($notice, $applicationUrl): bool {
        $mail->assertHasSubject($notice)
            ->assertSeeInHtml($notice)
            ->assertSeeInHtml($applicationUrl);

        return true;
    });
})->with([
    'company name' => [['name' => 'Elena Kostova', 'company_name' => 'Horizon Labs'], 'Horizon Labs'],
    'missing company name' => [['name' => 'Elena Kostova', 'company_name' => null], 'Elena Kostova'],
    'blank company name' => [['name' => 'Elena Kostova', 'company_name' => '   '], 'Elena Kostova'],
]);

test('a mail failure keeps the application and logs the error', function () {
    $mailer = Mail::getFacadeRoot();

    expect($mailer)->toBeInstanceOf(MailFake::class);

    // The fake records mail instead of sending it. Restore the mailer so the send can fail.
    Mail::swap($mailer->manager);
    app()->forgetInstance('mailer');

    Event::listen(MessageSending::class, function (): never {
        throw new RuntimeException('smtp down');
    });

    /** @var list<MessageLogged> $errors */
    $errors = [];

    Log::listen(function (MessageLogged $event) use (&$errors): void {
        if ($event->level === 'error') {
            $errors[] = $event;
        }
    });

    $owner = User::factory()->employer()->create(['company_name' => 'Horizon Labs']);
    $job = Job::factory()->for($owner, 'employer')->create();
    $candidate = User::factory()->candidate()->create();
    giveCandidateACv($candidate, '%PDF-1.4 original');

    $this->actingAs($candidate)
        ->post(route('applications.store', $job))
        ->assertRedirect(route('jobs.show', $job))
        ->assertSessionHas('status', 'Application sent.');

    $application = Application::query()->sole();

    expect($application->user_id)->toBe($candidate->id)
        ->and($application->job_id)->toBe($job->id)
        ->and(Storage::disk('local')->exists($application->cv_path))->toBeTrue()
        ->and($errors)->toHaveCount(2)
        ->and($errors[0]->message)->toBe('Failed to send application received email.')
        ->and($errors[0]->context['application_id'])->toBe($application->id)
        ->and($errors[0]->context['exception'])->toBeInstanceOf(RuntimeException::class)
        ->and($errors[0]->context['exception']->getMessage())->toBe('smtp down')
        ->and($errors[1]->message)->toBe('Failed to send new application email.')
        ->and($errors[1]->context['application_id'])->toBe($application->id)
        ->and($errors[1]->context['exception'])->toBeInstanceOf(RuntimeException::class)
        ->and($errors[1]->context['exception']->getMessage())->toBe('smtp down');
});
