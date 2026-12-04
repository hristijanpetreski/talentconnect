<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Send a verified user to the dashboard for their role.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return redirect()->route(match ($user->role) {
            Role::Employer => 'employer.dashboard',
            Role::Candidate => 'candidate.dashboard',
        });
    }
}
