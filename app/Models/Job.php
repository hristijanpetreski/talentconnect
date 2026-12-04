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
}
