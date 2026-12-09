<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('the job owner and the applicant can download the cv from apply time', function () {
    Storage::fake('local');

    $owner = User::factory()->employer()->create();
    $applicant = User::factory()->candidate()->create();
    $otherEmployer = User::factory()->employer()->create();
    $otherCandidate = User::factory()->candidate()->create();
    $job = Job::factory()->for($owner, 'employer')->create(['title' => 'Backend role']);
    $path = 'cvs/'.Str::uuid()->toString().'.pdf';

    Storage::disk('local')->put($path, '%PDF-1.4 apply-time');

    $cv = Cv::factory()->for($applicant, 'candidate')->create([
        'path' => $path,
        'original_name' => 'Mina-CV.pdf',
        'size' => strlen('%PDF-1.4 apply-time'),
    ]);

    $this->actingAs($applicant)
        ->post(route('applications.store', $job))
        ->assertRedirect();

    $application = Application::query()->sole();

    Storage::disk('local')->put('cvs/later.pdf', '%PDF-1.4 later');
    $cv->update([
        'path' => 'cvs/later.pdf',
        'original_name' => 'Later.pdf',
        'size' => strlen('%PDF-1.4 later'),
    ]);

    expect($application->refresh()->original_name)->toBe('Mina-CV.pdf')
        ->and($application->cv_path)->not->toBe($cv->path)
        ->and(Storage::disk('local')->get($application->cv_path))->toBe('%PDF-1.4 apply-time');

    $this->actingAsGuest()
        ->get(route('applications.cv', $application))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->candidate()->create())
        ->get(route('applications.cv', $application))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($otherEmployer)
        ->get(route('applications.cv', $application))
        ->assertForbidden()
        ->assertDontSee('%PDF-1.4 apply-time');

    $this->actingAs($otherCandidate)
        ->get(route('applications.cv', $application))
        ->assertForbidden()
        ->assertDontSee('%PDF-1.4 apply-time');

    $applicantDownload = $this->actingAs($applicant)
        ->get(route('applications.cv', $application))
        ->assertOk()
        ->assertDownload('Mina-CV.pdf');

    $ownerDownload = $this->actingAs($owner)
        ->get(route('applications.cv', $application))
        ->assertOk()
        ->assertDownload('Mina-CV.pdf');

    expect($applicantDownload->streamedContent())->toBe('%PDF-1.4 apply-time')
        ->and($ownerDownload->streamedContent())->toBe('%PDF-1.4 apply-time')
        ->and($applicantDownload->streamedContent())->not->toBe('%PDF-1.4 later');

    $this->actingAs($owner)
        ->get(route('employer.applications.show', $application))
        ->assertOk()
        ->assertSee('Download CV')
        ->assertSee('href="'.route('applications.cv', $application).'"', false);

    $this->actingAs($applicant)
        ->get(route('applications.mine'))
        ->assertOk()
        ->assertSee('Backend role')
        ->assertSee('Download CV')
        ->assertSee('href="'.route('applications.cv', $application).'"', false);
});

test('a missing apply-time cv is not found', function () {
    Storage::fake('local');

    $owner = User::factory()->employer()->create();
    $application = Application::factory()
        ->for(Job::factory()->for($owner, 'employer'))
        ->create([
            'cv_path' => 'applications/missing.pdf',
            'original_name' => 'Missing.pdf',
        ]);

    $this->actingAs($owner)
        ->get(route('applications.cv', $application))
        ->assertNotFound();
});

test('dashboard applicant counts still exclude withdrawn applications', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->for($employer, 'employer')->create();

    Application::factory()->for($job)->create(['status' => ApplicationStatus::New]);
    Application::factory()->for($job)->reviewed()->create();
    Application::factory()->for($job)->withdrawn()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($employer)
        ->get(route('employer.dashboard'))
        ->assertOk()
        ->assertSee('data-test="applicants">2<', false)
        ->assertSee('data-test="new-applicants">1<', false)
        ->assertSee('data-test="job-'.$job->id.'-applicants">2<', false)
        ->assertSee('data-test="job-'.$job->id.'-new-applicants">1<', false);
});
