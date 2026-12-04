<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    use AuthorizesRequests;

    /**
     * Store a new open job for the signed-in employer.
     */
    public function store(StoreJobRequest $request): RedirectResponse
    {
        $this->employer($request)->jobs()->create($this->jobAttributes($request));

        return $this->toDashboard(__('Job posted.'));
    }

    /**
     * Update a job the employer owns.
     */
    public function update(UpdateJobRequest $request, Job $job): RedirectResponse
    {
        $job->update($this->jobAttributes($request));

        return $this->toDashboard(__('Job updated.'));
    }

    /**
     * Hide the job from the public board without archiving it.
     */
    public function close(Job $job): RedirectResponse
    {
        $this->authorize('close', $job);

        $job->update(['closed_at' => now()]);

        return $this->toDashboard(__('Job closed.'));
    }

    /**
     * Put a closed job back on the public board.
     */
    public function reopen(Job $job): RedirectResponse
    {
        $this->authorize('reopen', $job);

        $job->update(['closed_at' => null]);

        return $this->toDashboard(__('Job reopened.'));
    }

    /**
     * Soft-delete the job. There is no hard delete in the UI.
     */
    public function archive(Job $job): RedirectResponse
    {
        $this->authorize('archive', $job);

        $job->delete();

        return $this->toDashboard(__('Job archived.'));
    }

    /**
     * Bring an archived job back.
     */
    public function restore(Job $job): RedirectResponse
    {
        $this->authorize('restore', $job);

        $job->restore();

        return $this->toDashboard(__('Job restored.'));
    }

    private function employer(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * Fields an employer is allowed to set. Owner, views, and closed_at stay out.
     *
     * @return array<string, mixed>
     */
    private function jobAttributes(StoreJobRequest|UpdateJobRequest $request): array
    {
        return $request->safe()->only([
            'title',
            'description',
            'location',
            'category',
            'employment_type',
            'salary',
        ]);
    }

    private function toDashboard(string $status): RedirectResponse
    {
        return redirect()
            ->route('employer.dashboard')
            ->with('status', $status);
    }
}
