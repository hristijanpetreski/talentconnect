<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    /**
     * Store a new status for an application the employer owns.
     *
     * Withdrawn applications are rejected by the policy. No email is sent.
     */
    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): RedirectResponse
    {
        $status = $request->enum('status', ApplicationStatus::class);

        if (! $status instanceof ApplicationStatus) {
            throw ValidationException::withMessages([
                'status' => __('The selected status is invalid.'),
            ]);
        }

        $application->update([
            'status' => $status,
        ]);

        return redirect()
            ->back(fallback: route('employer.applications.show', $application))
            ->with('status', __('Status updated.'));
    }
}
