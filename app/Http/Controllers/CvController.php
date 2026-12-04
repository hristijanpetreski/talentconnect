<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCvRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CvController extends Controller
{
    /**
     * Store the candidate's current CV on the private disk.
     *
     * One row per candidate. The previous private file is deleted only after
     * the new row has been saved.
     */
    public function store(StoreCvRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isCandidate()) {
            abort(403);
        }

        $file = $request->file('cv');

        if (! $file instanceof UploadedFile) {
            abort(422);
        }

        $path = $file->storeAs(
            'cvs',
            (string) Str::uuid().'.pdf',
            'local',
        );

        if (! is_string($path)) {
            abort(500);
        }

        $size = $file->getSize();

        if ($size === false) {
            Storage::disk('local')->delete($path);

            abort(500);
        }

        $previousPath = $user->cv?->path;

        try {
            $user->cv()->updateOrCreate(
                [],
                [
                    'path' => $path,
                    'original_name' => $this->originalName($file),
                    'size' => $size,
                ],
            );
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $path) {
            Storage::disk('local')->delete($previousPath);
        }

        return redirect()
            ->route('profile.edit')
            ->with('cv_status', __('Your CV was saved.'));
    }

    /**
     * The filename shown to users. The stored path is always a private UUID.
     */
    private function originalName(UploadedFile $file): string
    {
        $name = str_replace(["\0", '\\'], ['', '/'], $file->getClientOriginalName());
        $name = basename($name);

        if ($name === '' || $name === '.' || $name === '..') {
            return 'cv.pdf';
        }

        if (mb_strlen($name) > 255) {
            $name = mb_substr($name, -255);
        }

        return $name;
    }
}
