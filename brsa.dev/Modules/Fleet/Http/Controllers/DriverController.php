<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Enums\AssignmentStatus;
use Modules\Fleet\Enums\DriverStatus;
use Modules\Fleet\Http\Requests\DriverRequest;
use Modules\Fleet\Services\FleetSequenceService;

class DriverController extends Controller
{
    public function index(Request $request)
    {
        $query = Driver::with(['employee', 'user'])
            ->withCount(['assignments as active_assignments_count' => fn ($q) => $q->where('status', AssignmentStatus::Active->value)])
            ->latest('id');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('license_no', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return view('fleet::backend.drivers.index', [
            'drivers' => $query->paginate(20)->withQueryString(),
            'statuses' => DriverStatus::cases(),
            'employees' => Employee::orderBy('name')->get(['id', 'name']),
            'users' => User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(DriverRequest $request, FleetSequenceService $sequences)
    {
        $data = $request->validated();
        $data['code'] = ($data['code'] ?? '') ?: $sequences->nextDriverCode();
        $data['status'] = $data['status'] ?? DriverStatus::Active->value;

        Driver::create($data);

        return back()->with('message', __('Chauffeur enregistré.'));
    }

    public function update(DriverRequest $request, Driver $driver)
    {
        $data = $request->validated();
        if (empty($data['code'])) {
            unset($data['code']);
        }

        $driver->update($data);

        return back()->with('message', __('Chauffeur mis à jour.'));
    }

    public function destroy(Driver $driver)
    {
        if ($driver->assignments()->where('status', AssignmentStatus::Active->value)->exists()) {
            return back()->with('not_permitted', __('Impossible d\'archiver un chauffeur avec une affectation active.'));
        }

        $driver->delete();

        return back()->with('message', __('Chauffeur archivé.'));
    }
}
