<?php

use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('the original name migration backfills applications that already exist', function () {
    $withCv = User::factory()->candidate()->create();
    $blankCv = User::factory()->candidate()->create();
    $withoutCv = User::factory()->candidate()->create();

    Cv::factory()->for($withCv, 'candidate')->create(['original_name' => 'Ada-Lovelace.pdf']);
    Cv::factory()->for($blankCv, 'candidate')->create(['original_name' => '']);

    $migration = require database_path('migrations/2026_12_09_120000_add_original_name_to_applications_table.php');
    $migration->down();

    $withCvId = insertApplicationWithoutOriginalName($withCv->id);
    $blankCvId = insertApplicationWithoutOriginalName($blankCv->id);
    $withoutCvId = insertApplicationWithoutOriginalName($withoutCv->id);

    $migration->up();

    $column = collect(Schema::getColumns('applications'))->firstWhere('name', 'original_name');

    expect(DB::table('applications')->where('id', $withCvId)->value('original_name'))->toBe('Ada-Lovelace.pdf')
        ->and(DB::table('applications')->where('id', $blankCvId)->value('original_name'))->toBe('cv.pdf')
        ->and(DB::table('applications')->where('id', $withoutCvId)->value('original_name'))->toBe('cv.pdf')
        ->and($column)->not->toBeNull()
        ->and($column['nullable'])->toBeFalse();
});

function insertApplicationWithoutOriginalName(int $userId): int
{
    $jobId = Job::factory()->create()->id;

    return DB::table('applications')->insertGetId([
        'job_id' => $jobId,
        'user_id' => $userId,
        'cv_path' => 'applications/existing.pdf',
        'cover_letter' => null,
        'status' => 'new',
        'withdrawn_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
