<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Fleet\Entities\Assignment;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\AssignmentStatus;
use Modules\Fleet\Http\Requests\AssignmentRequest;
use Modules\Fleet\Services\AssignmentService;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Assignment::with(['vehicle', 'driver', 'project'])->latest('assigned_from');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }

        return view('fleet::backend.assignments.index', [
            'assignments' => $query->paginate(20)->withQueryString(),
            'statuses' => AssignmentStatus::cases(),
            'vehicles' => Vehicle::whereIn('status', ['available', 'assigned'])->orderBy('code')->get(),
            'drivers' => Driver::where('status', 'active')->orderBy('name')->get(),
            'projects' => Schema::hasTable('projects')
                ? DB::table('projects')->orderBy('title')->limit(1000)->get(['id', 'title'])
                : collect(),
            'activeCount' => Assignment::where('status', AssignmentStatus::Active->value)->count(),
        ]);
    }

    public function store(AssignmentRequest $request, AssignmentService $service)
    {
        $assignment = $service->open($request->validated());

        return redirect()->route('fleet.assignments.index')
            ->with('message', __('Affectation #:id créée.', ['id' => $assignment->id]));
    }

    public function close(Request $request, Assignment $assignment, AssignmentService $service)
    {
        $data = $request->validate([
            'odometer_end' => ['required', 'numeric', 'min:0'],
            'assigned_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->close($assignment, $data);

        return back()->with('message', __('Affectation clôturée.'));
    }
}
