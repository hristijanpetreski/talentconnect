<?php

use App\Models\Cv;

test('a cv belongs to one candidate and stores its file metadata', function () {
    $cv = Cv::factory()->create([
        'path' => 'cvs/example.pdf',
        'original_name' => 'Ada-Lovelace.pdf',
        'size' => 4096,
    ]);

    expect($cv->getTable())->toBe('cvs')
        ->and($cv->candidate->isCandidate())->toBeTrue()
        ->and($cv->candidate->cv?->is($cv))->toBeTrue()
        ->and($cv->fresh()?->size)->toBe(4096)
        ->and($cv->fresh()?->path)->toBe('cvs/example.pdf')
        ->and($cv->fresh()?->original_name)->toBe('Ada-Lovelace.pdf');
});

test('cv columns the profile upload writes are fillable', function () {
    $cv = new Cv;

    expect($cv->isFillable('user_id'))->toBeTrue()
        ->and($cv->isFillable('path'))->toBeTrue()
        ->and($cv->isFillable('original_name'))->toBeTrue()
        ->and($cv->isFillable('size'))->toBeTrue()
        ->and($cv->isFillable('id'))->toBeFalse();
});
