<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CvFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The candidate's current CV. One row per candidate.
 *
 * @property int $id
 * @property int $user_id
 * @property string $path
 * @property string $original_name
 * @property int $size
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $candidate
 */
#[Fillable(['user_id', 'path', 'original_name', 'size'])]
class Cv extends Model
{
    /** @use HasFactory<CvFactory> */
    use HasFactory;

    protected $table = 'cvs';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * The candidate this CV belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
