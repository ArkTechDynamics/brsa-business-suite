<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Construction\Entities\ConstructionDailyReport;
use Modules\Construction\Entities\ConstructionEquipmentAssignment;
use Modules\Construction\Entities\ConstructionReserve;
use Modules\Construction\Entities\ConstructionSite;

class ConstructionFieldController extends Controller
{
    // -----------------------------------------------------------------
    // Rapports journaliers
    // -----------------------------------------------------------------
    public function dailyReportIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'daily']);
    }

    public function dailyReportStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validateDailyReport($request, $site);
        $data['submitted_by'] = auth()->id();
        if (($data['status'] ?? null) === 'validated') {
            $data['validated_by'] = auth()->id();
        }
        $site->dailyReports()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'daily'])
            ->with('message', __('Rapport journalier enregistré.'));
    }

    public function dailyReportUpdate(Request $request, ConstructionDailyReport $report)
    {
        $data = $this->validateDailyReport($request, $report->site, $report);
        if (($data['status'] ?? null) === 'validated') {
            $data['validated_by'] = auth()->id();
        }
        $report->update($data);

        return redirect()->route('construction.sites.show', ['site' => $report->site_id, 'tab' => 'daily'])
            ->with('message', __('Rapport journalier mis à jour.'));
    }

    private function validateDailyReport(Request $request, ConstructionSite $site, ?ConstructionDailyReport $report = null): array
    {
        return $request->validate([
            'report_date' => [
                'required', 'date',
                Rule::unique('construction_daily_reports', 'report_date')
                    ->where('site_id', $site->id)
                    ->ignore($report?->id),
            ],
            'weather' => 'nullable|string|max:30',
            'workforce_count' => 'nullable|integer|min:0',
            'work_done' => 'required|string',
            'incidents' => 'nullable|string',
            'equipment_notes' => 'nullable|string',
            'status' => 'nullable|in:draft,submitted,validated',
        ]);
    }

    // -----------------------------------------------------------------
    // Engins / matériel
    // -----------------------------------------------------------------
    public function equipmentIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'equipment']);
    }

    public function equipmentStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validateEquipment($request);
        $this->assertEquipmentAvailable($data['asset_id']);
        $data['total_cost'] = round((float) $data['hours_used'] * (float) $data['hourly_rate'], 4);
        $site->equipmentAssignments()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'equipment'])
            ->with('message', __('Engin affecté au chantier.'));
    }

    public function equipmentUpdate(Request $request, ConstructionEquipmentAssignment $assignment)
    {
        $data = $this->validateEquipment($request);
        if (($data['status'] ?? 'active') === 'active') {
            $this->assertEquipmentAvailable($data['asset_id'], $assignment->id);
        }
        $data['total_cost'] = round((float) $data['hours_used'] * (float) $data['hourly_rate'], 4);
        $assignment->update($data);

        return redirect()->route('construction.sites.show', ['site' => $assignment->site_id, 'tab' => 'equipment'])
            ->with('message', __('Affectation mise à jour.'));
    }

    private function validateEquipment(Request $request): array
    {
        return $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'assigned_from' => 'required|date',
            'assigned_until' => 'nullable|date|after_or_equal:assigned_from',
            'operator_id' => 'nullable|exists:users,id',
            'hourly_rate' => 'required|numeric|min:0',
            'hours_used' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,returned',
            'notes' => 'nullable|string',
        ]) + ['hours_used' => 0];
    }

    /** R-BTP-09 : un engin ne peut pas être affecté à deux chantiers actifs. */
    private function assertEquipmentAvailable(int $assetId, ?int $ignoreId = null): void
    {
        $conflict = ConstructionEquipmentAssignment::query()
            ->where('asset_id', $assetId)
            ->where('status', 'active')
            ->when($ignoreId, fn ($query) => $query->where('id', '<>', $ignoreId))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'asset_id' => __('Cet engin est déjà affecté à un chantier actif (R-BTP-09).'),
            ]);
        }
    }

    // -----------------------------------------------------------------
    // Main-d'œuvre
    // -----------------------------------------------------------------
    public function laborIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'labor']);
    }

    public function laborStore(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'log_date' => 'required|date',
            'employee_id' => 'nullable|exists:employees,id',
            'worker_name' => 'nullable|required_without:employee_id|string|max:191',
            'hours' => 'required|numeric|min:0',
            'hourly_rate' => 'required|numeric|min:0',
            'task_description' => 'nullable|string',
        ]);

        $data['total_cost'] = round((float) $data['hours'] * (float) $data['hourly_rate'], 4);
        $data['created_by'] = auth()->id();
        $site->laborLogs()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'labor'])
            ->with('message', __('Main-d\'œuvre enregistrée.'));
    }

    // -----------------------------------------------------------------
    // Réserves
    // -----------------------------------------------------------------
    public function reserveIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'reserves']);
    }

    public function reserveStore(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'description' => 'required|string',
            'severity' => 'required|in:minor,major,blocking',
            'status' => 'nullable|in:open,in_progress,lifted',
            'statement_id' => ['nullable', 'integer', Rule::exists('construction_statements', 'id')->where('site_id', $site->id)],
            'raised_at' => 'nullable|date',
        ]);

        $data['raised_at'] = $data['raised_at'] ?? now();
        $data['status'] = $data['status'] ?? 'open';
        $site->reserves()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'reserves'])
            ->with('message', __('Réserve enregistrée.'));
    }

    public function reserveLift(ConstructionReserve $reserve)
    {
        if ($reserve->getRawOriginal('status') === 'lifted') {
            return back()->withErrors(['reserve' => __('Cette réserve est déjà levée.')]);
        }

        $reserve->update([
            'status' => 'lifted',
            'lifted_at' => now(),
            'lifted_by' => auth()->id(),
        ]);

        return redirect()->route('construction.sites.show', ['site' => $reserve->site_id, 'tab' => 'reserves'])
            ->with('message', __('Réserve levée.'));
    }

    // -----------------------------------------------------------------
    // Réceptions
    // -----------------------------------------------------------------
    public function acceptanceStore(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'acceptance_type' => 'required|in:provisional,final',
            'acceptance_date' => 'required|date',
            'report_document_id' => 'nullable|integer|min:1',
            'retention_release_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,signed,effective',
            'signed_by_client_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($data['acceptance_type'] === 'final' && $site->hasBlockingReserves()) {
            throw ValidationException::withMessages([
                'acceptance_type' => __('Des réserves bloquantes sont ouvertes : la réception définitive est impossible (R-BTP-08).'),
            ]);
        }

        if ($data['acceptance_type'] === 'final' && ! $site->acceptances()->where('acceptance_type', 'provisional')->exists()) {
            throw ValidationException::withMessages([
                'acceptance_type' => __('La réception définitive exige une réception provisoire préalable.'),
            ]);
        }

        if ($data['acceptance_type'] !== 'final' && (float) ($data['retention_release_amount'] ?? 0) > 0) {
            throw ValidationException::withMessages([
                'retention_release_amount' => __('La retenue de garantie n\'est libérée qu\'après la réception définitive (R-BTP-01).'),
            ]);
        }

        $site->acceptances()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'reserves'])
            ->with('message', __('Réception enregistrée.'));
    }
}
