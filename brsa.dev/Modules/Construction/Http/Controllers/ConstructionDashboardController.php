<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Services\ConstructionProgressService;

class ConstructionDashboardController extends Controller
{
    public function __construct(private ConstructionProgressService $progress)
    {
    }

    public function dashboard()
    {
        $stats = $this->progress->dashboard();

        return view('construction::backend.dashboard', $stats);
    }

    public function reportsMargin()
    {
        $sites = ConstructionSite::with('customer')->orderBy('code')->get();
        $rows = $sites->map(fn (ConstructionSite $site) => [
            'site' => $site,
            'summary' => $this->progress->summary($site),
        ]);

        return view('construction::backend.reports.margin', compact('rows'));
    }

    public function reportsProgress()
    {
        $sites = ConstructionSite::with('customer')->orderBy('code')->get();
        $rows = $sites->map(fn (ConstructionSite $site) => [
            'site' => $site,
            'physical' => $this->progress->physical($site),
            'financial' => $this->progress->financial($site),
            'budget' => $this->progress->budget($site),
        ]);

        return view('construction::backend.reports.progress', compact('rows'));
    }
}
