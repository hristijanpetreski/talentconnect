<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the landing page with the three newest open jobs.
     */
    public function __invoke(): View
    {
        return view('home', [
            'jobs' => Job::query()
                ->with('employer')
                ->open()
                ->latest()
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            'openJobsCount' => Job::query()->open()->count(),
            'categories' => Job::query()->open()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }
}
