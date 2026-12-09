<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\StoreApplicationRequest;
use App\Mail\ApplicationReceived;
use App\Mail\NewApplicationForJob;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ApplicationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Copy the candidate's current CV, then store the application.
     *
     * The copy is the file employers download later. Replacing the CV
     * afterwards does not change this application. The application emails
     * go out after the row is stored. A mail failure is logged and does
     * not remove the application.
     */
    public function store(StoreApplicationRequest $request, Job $job): RedirectResponse
    {
        $candidate = $request->user();

        if (! $candidate instanceof User) {
            abort(403);
        }

        $cv = $candidate->cv()->firstOrFail();

        $path = $this->copyCv($cv);

        try {
            $application = $candidate->applications()->create([
                'job_id' => $job->id,
                'cv_path' => $path,
                'original_name' => $cv->original_name,
                'cover_letter' => $this->coverLetter($request),
                'status' => ApplicationStatus::New,
            ]);
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages([
                'job_id' => __('You have already applied for this job.'),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        $this->sendApplicationEmails($application);

        return redirect()
            ->route('jobs.show', $job)
            ->with('status', __('Application sent.'));
    }

    /**
     * Mark the candidate's application as withdrawn.
     *
     * Withdrawing an application that is already withdrawn does not change the row.
     */
    public function withdraw(Application $application): RedirectResponse
    {
        $this->authorize('withdraw', $application);

        if ($application->isWithdrawn()) {
            return redirect()
                ->route('applications.mine')
                ->with('status', __('This application is already withdrawn.'));
        }

        $application->update([
            'withdrawn_at' => now(),
        ]);

        return redirect()
            ->route('applications.mine')
            ->with('status', __('Application withdrawn.'));
    }

    /**
     * Email the candidate and the job owner.
     *
     * Each send stands alone. A failure is logged and the application stays stored.
     */
    private function sendApplicationEmails(Application $application): void
    {
        $application->load(['candidate', 'job.employer']);

        try {
            Mail::to($application->candidate)->send(new ApplicationReceived($application));
        } catch (Throwable $exception) {
            Log::error('Failed to send application received email.', [
                'application_id' => $application->id,
                'exception' => $exception,
            ]);
        }

        try {
            Mail::to($application->job->employer)->send(new NewApplicationForJob($application));
        } catch (Throwable $exception) {
            Log::error('Failed to send new application email.', [
                'application_id' => $application->id,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Store a private copy of the CV under applications/{uuid}.pdf.
     */
    private function copyCv(Cv $cv): string
    {
        $path = 'applications/'.((string) Str::uuid()).'.pdf';

        if (Storage::disk('local')->copy($cv->path, $path) !== true) {
            throw new RuntimeException('Could not store a copy of the CV.');
        }

        return $path;
    }

    private function coverLetter(StoreApplicationRequest $request): ?string
    {
        $coverLetter = $request->validated('cover_letter');

        return is_string($coverLetter) ? $coverLetter : null;
    }
}
