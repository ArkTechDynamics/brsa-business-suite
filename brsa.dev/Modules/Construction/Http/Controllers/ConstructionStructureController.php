<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Construction\Entities\ConstructionContract;
use Modules\Construction\Entities\ConstructionLot;
use Modules\Construction\Entities\ConstructionMetreLine;
use Modules\Construction\Entities\ConstructionPhase;
use Modules\Construction\Entities\ConstructionPriceScheduleItem;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Services\ConstructionSequenceService;

class ConstructionStructureController extends Controller
{
    public function __construct(private ConstructionSequenceService $sequences)
    {
    }

    // -----------------------------------------------------------------
    // Contrat / marché
    // -----------------------------------------------------------------
    public function contractStore(Request $request, ConstructionSite $site)
    {
        return $this->saveContract($request, $site, $site->contract);
    }

    public function contractUpdate(Request $request, ConstructionContract $contract)
    {
        return $this->saveContract($request, $contract->site, $contract);
    }

    private function saveContract(Request $request, ConstructionSite $site, ?ConstructionContract $contract)
    {
        $data = $request->validate([
            'contract_no' => 'nullable|string|max:40|unique:construction_contracts,contract_no' . ($contract ? ',' . $contract->id : ''),
            'contract_type' => 'required|in:' . implode(',', array_keys(config('construction.contract_types'))),
            'amount' => 'required|numeric|min:0',
            'vat_applicable' => 'nullable|boolean',
            'signed_at' => 'nullable|date',
            'client_id' => 'nullable|exists:customers,id',
            'retention_rate' => 'nullable|numeric|min:0|max:100',
            'advance_amount' => 'nullable|numeric|min:0',
            'status' => 'required|string|max:30',
            'document_id' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $data['contract_no'] = $data['contract_no'] ?? $this->sequences->nextContractNo();
        $data['vat_applicable'] = $request->boolean('vat_applicable');

        $site->contract()->updateOrCreate([], $data);
        $site->update(['contract_amount' => $data['amount']]);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'contract'])
            ->with('message', __('Contrat enregistré.'));
    }

    // -----------------------------------------------------------------
    // Lots
    // -----------------------------------------------------------------
    public function lotStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validateLot($request, $site);
        $site->lots()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'lots'])
            ->with('message', __('Lot ajouté.'));
    }

    public function lotUpdate(Request $request, ConstructionLot $lot)
    {
        $data = $this->validateLot($request, $lot->site, $lot);
        $lot->update($data);

        return redirect()->route('construction.sites.show', ['site' => $lot->site_id, 'tab' => 'lots'])
            ->with('message', __('Lot mis à jour.'));
    }

    public function lotDestroy(ConstructionLot $lot)
    {
        $siteId = $lot->site_id;
        $lot->delete();

        return redirect()->route('construction.sites.show', ['site' => $siteId, 'tab' => 'lots'])
            ->with('message', __('Lot supprimé.'));
    }

    private function validateLot(Request $request, ConstructionSite $site, ?ConstructionLot $lot = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'budget_amount' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0|max:100',
            'responsible_id' => 'nullable|exists:users,id',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:active,closed',
        ]);

        $duplicate = $site->lots()->where('code', $data['code'])
            ->when($lot, fn ($query) => $query->where('id', '<>', $lot->id))
            ->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => __('Ce code de lot existe déjà pour ce chantier.'),
            ]);
        }

        return $data;
    }

    // -----------------------------------------------------------------
    // BPU (bordereau des prix unitaires)
    // -----------------------------------------------------------------
    public function priceScheduleIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'bpu']);
    }

    public function priceScheduleStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validatePriceItem($request, $site);
        $site->priceScheduleItems()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'bpu'])
            ->with('message', __('Poste BPU ajouté.'));
    }

    public function priceScheduleUpdate(Request $request, ConstructionPriceScheduleItem $item)
    {
        $data = $this->validatePriceItem($request, $item->site, $item);
        $item->update($data);

        return redirect()->route('construction.sites.show', ['site' => $item->site_id, 'tab' => 'bpu'])
            ->with('message', __('Poste BPU mis à jour.'));
    }

    public function priceScheduleDestroy(ConstructionPriceScheduleItem $item)
    {
        $siteId = $item->site_id;
        $item->delete();

        return redirect()->route('construction.sites.show', ['site' => $siteId, 'tab' => 'bpu'])
            ->with('message', __('Poste BPU supprimé.'));
    }

    private function validatePriceItem(Request $request, ConstructionSite $site, ?ConstructionPriceScheduleItem $item = null): array
    {
        $data = $request->validate([
            'item_code' => 'required|string|max:40',
            'designation' => 'required|string|max:191',
            'unit' => 'required|string|max:20',
            'quantity' => 'required|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'lot_id' => ['nullable', 'integer', Rule::exists('construction_lots', 'id')->where('site_id', $site->id)],
            'product_id' => 'nullable|exists:products,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $duplicate = $site->priceScheduleItems()->where('item_code', $data['item_code'])
            ->when($item, fn ($query) => $query->where('id', '<>', $item->id))
            ->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'item_code' => __('Ce code de poste existe déjà pour ce chantier.'),
            ]);
        }

        $data['total_price'] = round((float) $data['quantity'] * (float) $data['unit_price'], 4);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    // -----------------------------------------------------------------
    // Métrés
    // -----------------------------------------------------------------
    public function metreIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'metres']);
    }

    public function metreStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validateMetre($request, $site);
        $data['created_by'] = auth()->id();
        $site->metreLines()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'metres'])
            ->with('message', __('Ligne de métré ajoutée.'));
    }

    public function metreUpdate(Request $request, ConstructionMetreLine $line)
    {
        $data = $this->validateMetre($request, $line->site);
        $line->update($data);

        return redirect()->route('construction.sites.show', ['site' => $line->site_id, 'tab' => 'metres'])
            ->with('message', __('Ligne de métré mise à jour.'));
    }

    public function metreDestroy(ConstructionMetreLine $line)
    {
        $siteId = $line->site_id;
        $line->delete();

        return redirect()->route('construction.sites.show', ['site' => $siteId, 'tab' => 'metres'])
            ->with('message', __('Ligne de métré supprimée.'));
    }

    private function validateMetre(Request $request, ConstructionSite $site): array
    {
        $data = $request->validate([
            'designation' => 'required|string|max:191',
            'unit' => 'required|string|max:20',
            'quantity' => 'required|numeric|min:0',
            'unit_cost' => 'required|numeric|min:0',
            'lot_id' => ['nullable', 'integer', Rule::exists('construction_lots', 'id')->where('site_id', $site->id)],
            'price_schedule_item_id' => ['nullable', 'integer', Rule::exists('construction_price_schedule_items', 'id')->where('site_id', $site->id)],
            'type' => 'required|in:' . implode(',', array_keys(config('construction.metre_types'))),
            'notes' => 'nullable|string',
        ]);

        $data['total_cost'] = round((float) $data['quantity'] * (float) $data['unit_cost'], 4);

        return $data;
    }

    // -----------------------------------------------------------------
    // Phases / planning
    // -----------------------------------------------------------------
    public function phaseIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'phases']);
    }

    public function phaseStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validatePhase($request, $site);
        $site->phases()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'phases'])
            ->with('message', __('Phase ajoutée.'));
    }

    public function phaseUpdate(Request $request, ConstructionPhase $phase)
    {
        $data = $this->validatePhase($request, $phase->site);
        $phase->update($data);

        return redirect()->route('construction.sites.show', ['site' => $phase->site_id, 'tab' => 'phases'])
            ->with('message', __('Phase mise à jour.'));
    }

    private function validatePhase(Request $request, ConstructionSite $site): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'lot_id' => ['nullable', 'integer', Rule::exists('construction_lots', 'id')->where('site_id', $site->id)],
            'planned_start' => 'required|date',
            'planned_end' => 'required|date|after_or_equal:planned_start',
            'actual_start' => 'nullable|date',
            'actual_end' => 'nullable|date|after_or_equal:actual_start',
            'progress_percent' => 'nullable|numeric|min:0|max:100',
            'weight' => 'nullable|numeric|min:0',
            'status' => 'required|in:' . implode(',', array_keys(\Modules\Construction\Enums\PhaseStatus::labels())),
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
