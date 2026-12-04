<?php

namespace App\Models;

use App\Enums\EmploymentType;
use Carbon\CarbonImmutable;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A job posting.
 *
 * The table is `job_listings` because Laravel already uses `jobs` for the queue.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $description
 * @property string $location
 * @property string $category
 * @property EmploymentType $employment_type
 * @property string|null $salary
 * @property int $views
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $deleted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $employer
 * @property-read Collection<int, Application> $applications
 */
#[Fillable([
    'user_id',
    'title',
    'description',
    'location',
    'category',
    'employment_type',
    'salary',
    'views',
    'closed_at',
])]
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'job_listings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'views' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * The employer who posted this job.
     *
     * @return BelongsTo<User, $this>
     */
    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Applications submitted for this job, including withdrawn ones.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Postings that are still on the public board.
     *
     * A closed job stays in the table. An archived job is soft-deleted, and
     * this scope excludes it even when trashed rows are included.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('closed_at')->whereNull($this->getDeletedAtColumn());
    }

    /**
     * Whether this posting is on the public board and can take applications.
     */
    public function isOpen(): bool
    {
        return $this->closed_at === null && ! $this->trashed();
    }

    /**
     * Narrow the public board by keyword, location, and category.
     *
     * Keyword matches the title or description. Location is a substring match.
     * Both are case-insensitive. Category is an exact match. Empty values are ignored.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $keyword, string $location, string $category): void
    {
        $keyword = trim($keyword);
        $location = trim($location);
        $category = trim($category);

        $query->when($keyword !== '', function (Builder $query) use ($keyword): void {
            $pattern = '%'.$keyword.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereLike('title', $pattern)
                    ->orWhereLike('description', $pattern);
            });
        })->when($location !== '', function (Builder $query) use ($location): void {
            $query->whereLike('location', '%'.$location.'%');
        })->when($category !== '', function (Builder $query) use ($category): void {
            $query->where('category', $category);
        });
    }

    /**
     * Jobs this candidate has no application for.
     *
     * A withdrawn application still has a row, so that job stays excluded.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function notAppliedBy(Builder $query, User $candidate): void
    {
        $query->whereDoesntHave('applications', function (Builder $applications) use ($candidate): void {
            $applications->whereBelongsTo($candidate, 'candidate');
        });
    }

    /**
     * Open jobs this candidate has not applied to, newest first.
     *
     * Closed and archived jobs are excluded. Withdrawn applications still count
     * as applied.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function suggestableFor(Builder $query, User $candidate): void
    {
        $query->open()
            ->notAppliedBy($candidate)
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * The company shown on the board.
     *
     * Uses company_name, or the employer's name when that is empty.
     */
    public function companyName(): string
    {
        $company = $this->employer->company_name;

        if (is_string($company) && trim($company) !== '') {
            return $company;
        }

        return $this->employer->name;
    }

    /**
     * Count one public detail-page view.
     *
     * Guests and candidates increment the counter on every load, including a
     * refresh. An employer does not, including the owner and any other employer.
     */
    public function recordPublicView(?User $viewer): void
    {
        if ($viewer !== null && ! $viewer->isCandidate()) {
            return;
        }

        $this->increment('views');
    }
}
