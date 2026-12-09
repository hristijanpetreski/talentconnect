<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;

class ApplicationController extends Controller
{
    /**
     * Store a new status for an application the employer owns.
     *
     * Withdrawn applications are rejected by the policy. No email is sent.
     * The model casts the validated value to ApplicationStatus.
     */
    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): RedirectResponse
    {
        $application->update([
            'status' => $request->validated('status'),
        ]);

        return redirect()
            ->back(fallback: route('employer.applications.show', $application))
            ->with('status', __('Status updated.'));
    }
}
