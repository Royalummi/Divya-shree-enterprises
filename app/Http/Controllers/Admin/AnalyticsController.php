<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
    ) {}

    public function __invoke(): View
    {
        $metrics = $this->analytics->summary();

        return view('admin.analytics.index', compact('metrics'));
    }
}
