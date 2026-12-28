<?php

use App\Enums\ApplicationStatus;
use App\Mail\ApplicationReceived;
use App\Mail\ApplicationShortlisted;
use App\Mail\NewApplicationForJob;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Testing\Fakes\MailFake;

function employerStatusFormHtml(string $html, int $applicationId): string
{
    $matched = preg_match(
        '/<form\b(?=[^>]*data-test="status-form-'.$applicationId.'")[^>]*>.*?<\/form>/s',
        $html,
        $matches,
    );

    expect($matched)->toBe(1);

    return $matches[0];
}

function employerStatusSelectIsDisabled(string $formHtml): bool
{
    $matched = preg_match('/<select\b[^>]*>/s', $formHtml, $matches);

    expect($matched)->toBe(1);

    return preg_match('/\sdisabled(?![:\w])/', $matches[0]) === 1;
}

test('only the job owner can update an application that has not been withdrawn', function () {
    $owner = User::factory()->employer()->create();
    $otherEmployer = User::factory()->employer()->create();
    $applicant = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($applicant, 'candidate')->create();
    $withdrawn = Application::factory()->for($job)->for(User::factory()->candidate(), 'candidate')->withdrawn()->create();

    expect($owner->can('update', $application))->toBeTrue()
        ->and($owner->can('view', $application))->toBeTrue()
        ->and($applicant->can('view', $application))->toBeTrue()
        ->and($applicant->can('update', $application))->toBeFalse()
        ->and($otherEmployer->can('update', $application))->toBeFalse()
        ->and($owner->can('update', $withdrawn))->toBeFalse()
        ->and($applicant->can('update', $withdrawn))->toBeFalse();
});

test('a status change is still there after reload', function () {
    Mail::fake();

    $owner = User::factory()->employer()->create();
    $intruder = User::factory()->candidate()->create();
    $otherJob = Job::factory()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $application = Application::factory()->for($job)->create([
        'status' => ApplicationStatus::New,
    ]);

    $this->actingAs($owner)
        ->from(route('employer.applications.show', $application))
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Reviewed->value,
            'user_id' => $intruder->id,
            'job_id' => $otherJob->id,
            'withdrawn_at' => now()->toDateTimeString(),
        ])
        ->assertRedirect(route('employer.applications.show', $application))
        ->assertSessionHas('status', 'Status updated.');

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Reviewed)
        ->and($application->user_id)->not->toBe($intruder->id)
        ->and($application->job_id)->toBe($job->id)
        ->and($application->withdrawn_at)->toBeNull();

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Reviewed->value,
    ])->assertRedirect();

    expect($application->refresh()->status)->toBe(ApplicationStatus::Reviewed);

    foreach ([
        ApplicationStatus::Shortlisted,
        ApplicationStatus::Rejected,
        ApplicationStatus::New,
        ApplicationStatus::Reviewed,
    ] as $status) {
        $this->from(route('employer.applications.index', $job))
            ->patch(route('employer.applications.status', $application), [
                'status' => $status->value,
            ])
            ->assertRedirect(route('employer.applications.index', $job))
            ->assertSessionHas('status', 'Status updated.');

        expect($application->refresh()->status)->toBe($status)
            ->and($application->withdrawn_at)->toBeNull();

        $detail = $this->get(route('employer.applications.show', $application))
            ->assertOk()
            ->assertSee('Status updated.')
            ->assertSee('Backend role');

        $list = $this->get(route('employer.applications.index', $job))
            ->assertOk()
            ->assertSee('Backend role');

        $detailForm = employerStatusFormHtml($detail->getContent(), $application->id);
        $listForm = employerStatusFormHtml($list->getContent(), $application->id);

        expect($detailForm)->toContain('value="'.$status->value.'" selected')
            ->and($detailForm)->toContain('type="submit"')
            ->and($detailForm)->toContain('requestSubmit')
            ->and($detailForm)->toContain('value="PATCH"')
            ->and(employerStatusSelectIsDisabled($detailForm))->toBeFalse()
            ->and($listForm)->toContain('value="'.$status->value.'" selected')
            ->and($listForm)->toContain('requestSubmit')
            ->and($listForm)->toContain(route('employer.applications.status', $application))
            ->and(employerStatusSelectIsDisabled($listForm))->toBeFalse();
    }

    Mail::assertSent(ApplicationShortlisted::class, $application->candidate->email);
    Mail::assertSentTimes(ApplicationShortlisted::class, 1);
    Mail::assertNothingQueued();
});

test('guests candidates and other employers cannot change a status', function () {
    $owner = User::factory()->employer()->create();
    $applicant = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($applicant, 'candidate')->create([
        'status' => ApplicationStatus::New,
    ]);

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Shortlisted->value,
    ])->assertRedirect(route('login'));

    $this->actingAs($applicant)
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Shortlisted->value,
        ])
        ->assertForbidden();

    $this->actingAs(User::factory()->unverified()->employer()->create())
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Rejected->value,
        ])
        ->assertRedirect(route('verification.notice'));

    $this->actingAs(User::factory()->employer()->create())
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Reviewed->value,
        ])
        ->assertForbidden();

    expect($application->refresh()->status)->toBe(ApplicationStatus::New)
        ->and($application->withdrawn_at)->toBeNull();
});

test('a withdrawn application cannot be updated and its status control is disabled', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $application = Application::factory()->for($job)->reviewed()->withdrawn()->create();
    $before = Application::query()->findOrFail($application->id);

    $this->actingAs($owner)
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Shortlisted->value,
        ])
        ->assertForbidden();

    $after = Application::query()->findOrFail($application->id);

    expect($after->getRawOriginal('status'))->toBe('reviewed')
        ->and($after->getRawOriginal('status'))->toBe($before->getRawOriginal('status'))
        ->and($after->getRawOriginal('updated_at'))->toBe($before->getRawOriginal('updated_at'))
        ->and($after->withdrawn_at)->not->toBeNull();

    $list = $this->get(route('employer.applications.index', $job))->assertOk();
    $detail = $this->get(route('employer.applications.show', $application))
        ->assertOk()
        ->assertSee('Backend role')
        ->assertSee('data-test="withdrawn-badge"', false);

    $listForm = employerStatusFormHtml($list->getContent(), $application->id);
    $detailForm = employerStatusFormHtml($detail->getContent(), $application->id);

    expect(employerStatusSelectIsDisabled($listForm))->toBeTrue()
        ->and($listForm)->not->toContain('type="submit"')
        ->and($listForm)->toContain('value="reviewed" selected')
        ->and(employerStatusSelectIsDisabled($detailForm))->toBeTrue()
        ->and($detailForm)->not->toContain('type="submit"')
        ->and($detailForm)->toContain('value="reviewed" selected')
        ->and($detailForm)->not->toContain('requestSubmit');
});

test('shortlisting is confirmed in a modal because it emails the candidate', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $new = Application::factory()->for($job)
        ->for(User::factory()->candidate()->create(['name' => 'Mina Petrova']), 'candidate')
        ->create(['status' => ApplicationStatus::New]);
    $shortlisted = Application::factory()->for($job)->shortlisted()->create();
    $withdrawn = Application::factory()->for($job)->withdrawn()->create();

    $this->actingAs($owner);

    $list = $this->get(route('employer.applications.index', $job))->assertOk()->getContent();
    $detail = $this->get(route('employer.applications.show', $new))->assertOk()->getContent();

    foreach ([$list, $detail] as $html) {
        expect(employerStatusFormHtml($html, $new->id))
            ->toContain('data-modal="shortlist-application-'.$new->id.'"')
            ->toContain('Mina Petrova will be emailed that they were shortlisted for Backend role.')
            ->toContain('data-test="confirm-shortlist-'.$new->id.'"');
    }

    expect(employerStatusFormHtml($list, $shortlisted->id))->not->toContain('data-modal=')
        ->and(employerStatusFormHtml($list, $withdrawn->id))->not->toContain('data-modal=');
});

test('an invalid status is rejected', function (array $payload) {
    $owner = User::factory()->employer()->create();
    $application = Application::factory()->for(Job::factory()->for($owner, 'employer'))->create([
        'status' => ApplicationStatus::New,
    ]);
    $before = Application::query()->findOrFail($application->id);

    $payload['application_id'] = $application->id;

    $this->actingAs($owner)
        ->from(route('employer.applications.show', $application))
        ->patch(route('employer.applications.status', $application), $payload)
        ->assertRedirect(route('employer.applications.show', $application))
        ->assertInvalid(['status'], 'application-'.$application->id);

    $this->actingAs($owner)
        ->from(route('employer.applications.show', $application))
        ->followingRedirects()
        ->patch(route('employer.applications.status', $application), $payload)
        ->assertOk()
        ->assertSee('data-test="status-error-'.$application->id.'"', false);

    $after = Application::query()->findOrFail($application->id);

    expect($after->getRawOriginal('status'))->toBe('new')
        ->and($after->getRawOriginal('updated_at'))->toBe($before->getRawOriginal('updated_at'));
})->with([
    'unknown' => [['status' => 'hired']],
    'empty' => [['status' => '']],
    'missing' => [[]],
    'wrong case' => [['status' => 'Reviewed']],
]);

test('an invalid status error stays on the submitted row', function () {
    $owner = User::factory()->employer()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $submitted = Application::factory()->for($job)->create([
        'status' => ApplicationStatus::New,
    ]);
    $other = Application::factory()->for($job)->reviewed()->create();

    $page = $this->actingAs($owner)
        ->from(route('employer.applications.index', $job))
        ->followingRedirects()
        ->patch(route('employer.applications.status', $submitted), [
            'status' => 'hired',
            'application_id' => $submitted->id,
        ])
        ->assertOk()
        ->assertSee('Backend role');

    $submittedForm = employerStatusFormHtml($page->getContent(), $submitted->id);
    $otherForm = employerStatusFormHtml($page->getContent(), $other->id);

    expect($submittedForm)->toContain('data-test="status-error-'.$submitted->id.'"')
        ->and($submittedForm)->toContain('The selected status is invalid.')
        ->and($submittedForm)->not->toContain('value="new" selected')
        ->and($otherForm)->not->toContain('status-error')
        ->and($otherForm)->not->toContain('The selected status is invalid.')
        ->and($otherForm)->toContain('value="reviewed" selected')
        ->and($submitted->refresh()->status)->toBe(ApplicationStatus::New)
        ->and($other->refresh()->status)->toBe(ApplicationStatus::Reviewed);
});

test('the status route is throttled', function () {
    $route = Route::getRoutes()->getByName('employer.applications.status');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('employer/applications/{application}/status')
        ->and($route->methods())->toContain('PATCH')
        ->and($route->middleware())->toContain('throttle:10,1')
        ->and($route->middleware())->toContain('role:employer');

    $owner = User::factory()->employer()->create();
    $application = Application::factory()->for(Job::factory()->for($owner, 'employer'))->create([
        'status' => ApplicationStatus::New,
    ]);
    $sequence = [
        ApplicationStatus::Reviewed,
        ApplicationStatus::Shortlisted,
        ApplicationStatus::Rejected,
        ApplicationStatus::New,
    ];

    $this->actingAs($owner);

    foreach (range(1, 10) as $attempt) {
        $this->patch(route('employer.applications.status', $application), [
            'status' => $sequence[($attempt - 1) % 4]->value,
        ])->assertRedirect();
    }

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

    $updatedAt = $application->getRawOriginal('updated_at');

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Rejected->value,
    ])->assertTooManyRequests();

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted)
        ->and($application->getRawOriginal('updated_at'))->toBe($updatedAt);
});

test('changing the status to shortlisted emails the candidate once', function (array $employer, string $company) {
    Mail::fake();

    $owner = User::factory()->employer()->create($employer);
    $candidate = User::factory()->candidate()->create(['name' => 'Ivana Trajkovska']);
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend Developer']);
    $application = Application::factory()->for($job)->for($candidate, 'candidate')->reviewed()->create();

    $this->actingAs($owner)
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Shortlisted->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Status updated.');

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

    $line = "You've been shortlisted for {$job->title} at {$company}.";
    $applicationsUrl = route('applications.mine');

    Mail::assertSent(ApplicationShortlisted::class, $candidate->email);
    Mail::assertNotSent(ApplicationShortlisted::class, $owner->email);
    Mail::assertNotSent(ApplicationReceived::class);
    Mail::assertNotSent(NewApplicationForJob::class);
    Mail::assertSentTimes(ApplicationShortlisted::class, 1);
    Mail::assertNothingQueued();

    Mail::assertSent(ApplicationShortlisted::class, function (ApplicationShortlisted $mail) use ($line, $applicationsUrl): bool {
        $mail->assertHasSubject($line)
            ->assertSeeInHtml($line, escape: false)
            ->assertSeeInHtml($applicationsUrl);

        return true;
    });
})->with([
    'company name' => [['name' => 'Elena Kostova', 'company_name' => 'Horizon Labs'], 'Horizon Labs'],
    'missing company name' => [['name' => 'Elena Kostova', 'company_name' => null], 'Elena Kostova'],
    'blank company name' => [['name' => 'Elena Kostova', 'company_name' => '   '], 'Elena Kostova'],
]);

test('saving shortlisted again does not send another email', function () {
    Mail::fake();

    $owner = User::factory()->employer()->create();
    $candidate = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($candidate, 'candidate')->shortlisted()->create();

    $this->actingAs($owner)
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Shortlisted->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Status updated.');

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

    Mail::assertNothingSent();

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Reviewed->value,
    ])->assertRedirect();

    Mail::assertNothingSent();

    $this->patch(route('employer.applications.status', $application), [
        'status' => ApplicationStatus::Shortlisted->value,
    ])->assertRedirect();

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted);

    Mail::assertSent(ApplicationShortlisted::class, $candidate->email);
    Mail::assertSentTimes(ApplicationShortlisted::class, 1);
    Mail::assertNothingQueued();
});

test('other status changes do not send email', function (ApplicationStatus $from, ApplicationStatus $to) {
    Mail::fake();

    $owner = User::factory()->employer()->create();
    $application = Application::factory()
        ->for(Job::factory()->for($owner, 'employer'))
        ->create(['status' => $from]);

    $this->actingAs($owner)
        ->patch(route('employer.applications.status', $application), [
            'status' => $to->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Status updated.');

    expect($application->refresh()->status)->toBe($to);

    Mail::assertNothingSent();
    Mail::assertNothingQueued();
})->with([
    'new to reviewed' => [ApplicationStatus::New, ApplicationStatus::Reviewed],
    'reviewed to rejected' => [ApplicationStatus::Reviewed, ApplicationStatus::Rejected],
    'rejected to new' => [ApplicationStatus::Rejected, ApplicationStatus::New],
    'shortlisted to rejected' => [ApplicationStatus::Shortlisted, ApplicationStatus::Rejected],
    'reviewed saved again' => [ApplicationStatus::Reviewed, ApplicationStatus::Reviewed],
]);

test('a shortlist mail failure keeps the status and logs the error', function () {
    Mail::fake();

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
    $candidate = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create();
    $application = Application::factory()->for($job)->for($candidate, 'candidate')->reviewed()->create();

    $this->actingAs($owner)
        ->patch(route('employer.applications.status', $application), [
            'status' => ApplicationStatus::Shortlisted->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Status updated.');

    expect($application->refresh()->status)->toBe(ApplicationStatus::Shortlisted)
        ->and($errors)->toHaveCount(1)
        ->and($errors[0]->message)->toBe('Failed to send application shortlisted email.')
        ->and($errors[0]->context['application_id'])->toBe($application->id)
        ->and($errors[0]->context['exception'])->toBeInstanceOf(RuntimeException::class)
        ->and($errors[0]->context['exception']->getMessage())->toBe('smtp down');
});
