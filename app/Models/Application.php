<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A candidate's application to one job.
 *
 * `cv_path` is a copy of the CV taken at apply time. `withdrawn_at` is
 * independent of `status`: a withdrawn application keeps its status.
 *
 * @property int $id
 * @property int $job_id
 * @property int $user_id
 * @property string $cv_path
 * @property string|null $cover_letter
 * @property ApplicationStatus $status
 * @property CarbonImmutable|null $withdrawn_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Job $job
 * @property-read User $candidate
 */
#[Fillable([
    'job_id',
    'user_id',
    'cv_path',
    'cover_letter',
    'status',
    'withdrawn_at',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'withdrawn_at' => 'datetime',
        ];
    }

    /**
     * The job this application was submitted for, including an archived posting.
     *
     * Archiving a job hides it from the board. The application still belongs to it.
     *
     * @return BelongsTo<Job, $this>
     */
    public function job(): BelongsTo
    {
        $relation = $this->belongsTo(Job::class);

        $relation->withTrashed();

        return $relation;
    }

    /**
     * The candidate who applied.
     *
     * @return BelongsTo<User, $this>
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * A rejected application cannot be withdrawn. Withdrawal itself does not block this.
     */
    public function canBeWithdrawn(): bool
    {
        return $this->status !== ApplicationStatus::Rejected;
    }
}
