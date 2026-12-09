<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Mail\ApplicationShortlisted;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ApplicationController extends Controller
{
    /**
     * Store a new status for an application the employer owns.
     *
     * Withdrawn applications are rejected by the policy. The shortlist email
     * is sent only when the stored status changes to shortlisted. Saving
     * shortlisted again does not send another email. A mail failure is logged
     * and does not undo the status.
     */
    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): RedirectResponse
    {
        $application->update([
            'status' => $request->validated('status'),
        ]);

        if ($application->wasChanged('status') && $application->status === ApplicationStatus::Shortlisted) {
            $this->sendShortlistedEmail($application);
        }

        return redirect()
            ->back(fallback: route('employer.applications.show', $application))
            ->with('status', __('Status updated.'));
    }

    /**
     * Email the candidate that they were shortlisted.
     *
     * A failure is logged and the new status stays stored.
     */
    private function sendShortlistedEmail(Application $application): void
    {
        $application->load(['candidate', 'job.employer']);

        try {
            Mail::to($application->candidate)->send(new ApplicationShortlisted($application));
        } catch (Throwable $exception) {
            Log::error('Failed to send application shortlisted email.', [
                'application_id' => $application->id,
                'exception' => $exception,
            ]);
        }
    }
}
