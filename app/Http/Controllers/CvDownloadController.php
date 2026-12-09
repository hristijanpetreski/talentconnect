<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CvDownloadController extends Controller
{
    use AuthorizesRequests;

    /**
     * Download the CV copied when the candidate applied.
     *
     * The file and its filename are the apply-time copies. A CV uploaded
     * later is a different file and is not served here.
     */
    public function __invoke(Application $application): StreamedResponse
    {
        $this->authorize('view', $application);

        if (! Storage::disk('local')->exists($application->cv_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($application->cv_path, $application->original_name);
    }
}
