<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ApplicationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Copy the candidate's current CV, then store the application.
     *
     * The copy is the file employers will download later. Replacing the CV
     * afterwards does not change this application. Mail is intentionally not
     * sent here.
     */
    public function store(StoreApplicationRequest $request, Job $job): RedirectResponse
    {
        $candidate = $request->user();

        if (! $candidate instanceof User) {
            abort(403);
        }

        $cv = $candidate->cv;

        if (! $cv instanceof Cv) {
            throw ValidationException::withMessages([
                'cv' => __('Upload a CV on your profile before you apply.'),
            ]);
        }

        $path = $this->copyCv($cv);

        try {
            $candidate->applications()->create([
                'job_id' => $job->id,
                'cv_path' => $path,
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

        if ($application->withdrawn_at !== null) {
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
     * Store a private copy of the CV under applications/{uuid}.pdf.
     */
    private function copyCv(Cv $cv): string
    {
        $path = 'applications/'.((string) Str::uuid()).'.pdf';

        if (Storage::disk('local')->copy($cv->path, $path) !== true) {
            abort(500);
        }

        return $path;
    }

    private function coverLetter(StoreApplicationRequest $request): ?string
    {
        $coverLetter = $request->validated('cover_letter');

        return is_string($coverLetter) ? $coverLetter : null;
    }
}
