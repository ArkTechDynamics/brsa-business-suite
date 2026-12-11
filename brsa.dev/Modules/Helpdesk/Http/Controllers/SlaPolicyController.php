<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Http\Requests\StoreSlaPolicyRequest;
use Modules\Helpdesk\Services\SlaService;

class SlaPolicyController extends Controller
{
    public function index(Request $request, SlaService $sla)
    {
        $policies = SlaPolicy::withCount(['categories', 'tickets'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $editing = $request->filled('edit')
            ? SlaPolicy::find($request->integer('edit'))
            : null;

        return view('helpdesk::backend.sla.index', compact('policies', 'editing', 'sla'));
    }

    public function store(StoreSlaPolicyRequest $request)
    {
        $data = $this->payload($request);

        DB::transaction(function () use ($data) {
            $policy = SlaPolicy::create($data);
            if ($policy->is_default) {
                SlaPolicy::where('id', '!=', $policy->id)->update(['is_default' => false]);
            }
        });

        return redirect()->route('helpdesk.sla.index')
            ->with('message', __('Politique SLA créée.'));
    }

    public function update(StoreSlaPolicyRequest $request, SlaPolicy $policy)
    {
        $data = $this->payload($request);

        DB::transaction(function () use ($policy, $data) {
            $policy->update($data);
            if ($policy->is_default) {
                SlaPolicy::where('id', '!=', $policy->id)->update(['is_default' => false]);
            }
        });

        return redirect()->route('helpdesk.sla.index')
            ->with('message', __('Politique SLA mise à jour.'));
    }

    private function payload(StoreSlaPolicyRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['is_default'] = $request->boolean('is_default');
        $data['business_hours'] = $this->businessHours($request);

        unset(
            $data['business_hours_enabled'],
            $data['business_hours_days'],
            $data['business_hours_start'],
            $data['business_hours_end']
        );

        return $data;
    }

    private function businessHours(Request $request): ?array
    {
        if (!$request->boolean('business_hours_enabled')) {
            return null;
        }

        $days = array_values(array_unique(array_map('intval', (array) $request->input('business_hours_days', []))));
        $days = array_values(array_filter($days, fn (int $day) => $day >= 1 && $day <= 7));

        if (!$days) {
            return null;
        }

        return [
            'timezone' => 'Africa/Dakar',
            'days' => $days,
            'start' => $request->input('business_hours_start', '08:00'),
            'end' => $request->input('business_hours_end', '18:00'),
        ];
    }
}
