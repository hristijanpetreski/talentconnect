<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property string|null $phone
 * @property string|null $company_name
 * @property string|null $preferred_category
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Job> $jobs
 * @property-read Collection<int, Application> $applications
 * @property-read Cv|null $cv
 */
#[Fillable(['name', 'email', 'password', 'phone', 'preferred_category'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Determine whether the user is an employer.
     */
    public function isEmployer(): bool
    {
        return $this->role === Role::Employer;
    }

    /**
     * Determine whether the user is a candidate.
     */
    public function isCandidate(): bool
    {
        return $this->role === Role::Candidate;
    }

    /**
     * Jobs this employer has posted. Archived jobs are excluded.
     *
     * @return HasMany<Job, $this>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * Applications this candidate has submitted.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * The candidate's current CV.
     *
     * @return HasOne<Cv, $this>
     */
    public function cv(): HasOne
    {
        return $this->hasOne(Cv::class);
    }

    /**
     * The applications this candidate created most recently, including withdrawn ones.
     *
     * Job and employer are eager-loaded. An archived job is still included.
     *
     * @return Collection<int, Application>
     */
    public function recentApplications(int $limit = 3): Collection
    {
        return $this->applications()
            ->with('job.employer')
            ->latest()
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Up to five open jobs to suggest to this candidate.
     *
     * When a preferred category is set, open jobs in that category come first,
     * newest first. Remaining slots are the newest open jobs from other
     * categories. Jobs they already applied to are skipped, including after a
     * withdrawal. Closed and archived jobs are never included.
     *
     * @return Collection<int, Job>
     */
    public function suggestedJobs(int $limit = 5): Collection
    {
        $category = $this->preferred_category;

        if (! filled($category)) {
            return $this->suggestableJobs()->limit($limit)->get()->load('employer');
        }

        $preferred = $this->suggestableJobs()
            ->where('category', $category)
            ->limit($limit)
            ->get();

        $remaining = $limit - $preferred->count();

        if ($remaining < 1) {
            return $preferred->load('employer');
        }

        return $preferred->concat(
            $this->suggestableJobs()
                ->where('category', '!=', $category)
                ->limit($remaining)
                ->get(),
        )->load('employer');
    }

    /**
     * Open jobs this candidate has not applied to, newest first.
     *
     * @return Builder<Job>
     */
    private function suggestableJobs(): Builder
    {
        return Job::query()->suggestableFor($this);
    }
}
