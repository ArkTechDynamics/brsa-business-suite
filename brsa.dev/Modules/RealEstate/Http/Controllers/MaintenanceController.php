<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\MaintenanceRequest;
use Modules\RealEstate\Entities\Tenant;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Enums\MaintenanceStatus;
use Modules\RealEstate\Http\Requests\MaintenanceRequestRequest;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $requests = MaintenanceRequest::with(['unit.property', 'tenant', 'supplier'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->priority))
            ->latest('reported_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.maintenance.index', [
            'requests' => $requests,
            'priorities' => config('realestate.maintenance_priorities'),
        ]);
    }

    public function create()
    {
        return view('realestate::backend.maintenance.form', $this->formData());
    }

    public function store(MaintenanceRequestRequest $request)
    {
        $data = $request->validated();
        if ($data['status'] === MaintenanceStatus::Completed->value && empty($data['completed_at'])) {
            $data['completed_at'] = now();
        }

        $maintenance = MaintenanceRequest::create($data);

        return redirect()->route('realestate.maintenance.index')
            ->with('message', 'Demande de maintenance enregistrée (#'.$maintenance->id.').');
    }

    public function edit(MaintenanceRequest $maintenance)
    {
        return view('realestate::backend.maintenance.form', $this->formData($maintenance));
    }

    public function update(MaintenanceRequestRequest $request, MaintenanceRequest $maintenance)
    {
        $data = $request->validated();

        if ($data['status'] === MaintenanceStatus::Completed->value && empty($data['completed_at'])) {
            $data['completed_at'] = now();
        }
        if ($data['status'] !== MaintenanceStatus::Completed->value) {
            $data['completed_at'] = null;
        }

        $maintenance->update($data);

        return redirect()->route('realestate.maintenance.index')
            ->with('message', 'Demande de maintenance mise à jour.');
    }

    private function formData(?MaintenanceRequest $maintenance = null): array
    {
        return [
            'maintenance' => $maintenance,
            'units' => Unit::with('property')->orderBy('name')->get(),
            'leases' => Lease::orderBy('code')->get(['id', 'code']),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'company_name']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'priorities' => config('realestate.maintenance_priorities'),
        ];
    }
}
