<?php

use App\Models\Cv;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A real PDF, optionally reporting a different size in kilobytes.
 */
function cvPdfUpload(string $filename = 'cv.pdf', ?int $kilobytes = null): UploadedFile
{
    $contents = file_get_contents(database_path('seeders/files/sample-cv.pdf'));

    if (! is_string($contents) || $contents === '') {
        throw new RuntimeException('The sample CV could not be read.');
    }

    $upload = UploadedFile::fake()->createWithContent($filename, $contents);

    if ($kilobytes === null) {
        return $upload;
    }

    return $upload->size($kilobytes);
}

test('the cv upload route is throttled', function () {
    $route = Route::getRoutes()->getByName('cv.store');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('profile/cv')
        ->and($route->methods())->toContain('POST')
        ->and($route->middleware())->toContain('throttle:10,1');

    $this->actingAs(User::factory()->candidate()->create());

    foreach (range(1, 10) as $attempt) {
        $this->post(route('cv.store'), [])->assertRedirect();
    }

    $this->post(route('cv.store'), [])->assertTooManyRequests();
});

test('a non pdf is rejected with a validation message and nothing is stored', function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->actingAs(User::factory()->candidate()->create());

    $path = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents((string) $path, 'this is not a pdf');

    // A real upload, not a fake, so MIME is sniffed from the bytes.
    // The client name and client type both claim this is a PDF.
    $upload = new UploadedFile((string) $path, 'resume.pdf', 'application/pdf', null, true);

    $this->from(route('profile.edit'))
        ->followingRedirects()
        ->post(route('cv.store'), [
            'cv' => $upload,
        ])
        ->assertOk()
        ->assertSee('The CV must be a PDF.');

    expect(Cv::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('a file over 5 mb is rejected with a validation message', function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->actingAs(User::factory()->candidate()->create());

    $this->from(route('profile.edit'))
        ->followingRedirects()
        ->post(route('cv.store'), [
            'cv' => cvPdfUpload('large.pdf', 5121),
        ])
        ->assertOk()
        ->assertSee('The CV must not be larger than 5 MB.');

    expect(Cv::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('a valid pdf is stored on the private disk and is not publicly reachable', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->candidate()->create();
    $contents = file_get_contents(database_path('seeders/files/sample-cv.pdf'));

    $this->actingAs($user);

    $this->post(route('cv.store'), [
        'cv' => cvPdfUpload('Ivana-CV.pdf'),
    ])->assertRedirect(route('profile.edit'))
        ->assertSessionHas('cv_status', 'Your CV was saved.');

    $cv = $user->refresh()->cv;

    expect($cv)->not->toBeNull()
        ->and($contents)->toBeString()
        ->and($cv->original_name)->toBe('Ivana-CV.pdf')
        ->and($cv->path)->toStartWith('cvs/')
        ->and($cv->path)->toEndWith('.pdf')
        ->and($cv->path)->not->toContain('public')
        ->and($cv->size)->toBe(strlen((string) $contents))
        ->and(Storage::disk('local')->get($cv->path))->toBe($contents)
        ->and(Storage::disk('public')->exists($cv->path))->toBeFalse()
        ->and(config('filesystems.disks.local.root'))->toBe(storage_path('app/private'))
        ->and(config('filesystems.disks.public.root'))->toBe(storage_path('app/public'))
        ->and(is_file(storage_path('app/public/'.$cv->path)))->toBeFalse()
        ->and(is_file(public_path('storage/'.$cv->path)))->toBeFalse()
        ->and(is_file(public_path($cv->path)))->toBeFalse();

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Ivana-CV.pdf')
        ->assertSee('Replace')
        ->assertSee('Your CV was saved.');

    $this->get('/storage/'.$cv->path)
        ->assertForbidden()
        ->assertDontSee('%PDF', false);
});

test('replacing a cv deletes the previous private file and updates the shown name', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->candidate()->create();
    $oldPath = 'cvs/previous.pdf';
    Storage::disk('local')->put($oldPath, 'old-cv-bytes');

    Cv::factory()->for($user, 'candidate')->create([
        'path' => $oldPath,
        'original_name' => 'old-cv.pdf',
        'size' => strlen('old-cv-bytes'),
    ]);

    $other = User::factory()->candidate()->create();
    $otherPath = 'cvs/other.pdf';
    Storage::disk('local')->put($otherPath, 'other-cv-bytes');
    $otherCv = Cv::factory()->for($other, 'candidate')->create([
        'path' => $otherPath,
        'original_name' => 'other.pdf',
        'size' => strlen('other-cv-bytes'),
    ]);

    $contents = file_get_contents(database_path('seeders/files/sample-cv.pdf'));

    $this->actingAs($user);

    $this->post(route('cv.store'), [
        'cv' => cvPdfUpload('new-cv.pdf'),
    ])->assertRedirect(route('profile.edit'));

    $cv = $user->refresh()->cv;

    expect(Cv::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($cv)->not->toBeNull()
        ->and($cv->original_name)->toBe('new-cv.pdf')
        ->and($cv->path)->not->toBe($oldPath)
        ->and($cv->size)->toBe(strlen((string) $contents))
        ->and(Storage::disk('local')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('local')->get($cv->path))->toBe($contents)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($otherCv->fresh()?->path)->toBe($otherPath)
        ->and($otherCv->fresh()?->original_name)->toBe('other.pdf')
        ->and(Storage::disk('local')->get($otherPath))->toBe('other-cv-bytes');

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('new-cv.pdf')
        ->assertSee('Replace')
        ->assertDontSee('old-cv.pdf');
});

test('an employer cannot store a cv', function () {
    Storage::fake('local');

    $this->actingAs(User::factory()->employer()->create());

    $this->post(route('cv.store'), [
        'cv' => cvPdfUpload(),
    ])->assertForbidden();

    expect(Cv::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('a guest cannot store a cv', function () {
    Storage::fake('local');

    $this->post(route('cv.store'), [
        'cv' => cvPdfUpload(),
    ])->assertRedirect(route('login'));

    expect(Cv::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('an unverified candidate cannot store a cv', function () {
    Storage::fake('local');

    $this->actingAs(User::factory()->candidate()->unverified()->create());

    $this->post(route('cv.store'), [
        'cv' => cvPdfUpload(),
    ])->assertRedirect(route('verification.notice'));

    expect(Cv::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
