<?php

namespace Modules\Transit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Currency;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Transit\Entities\TransitActivity;
use Modules\Transit\Entities\TransitChargeType;
use Modules\Transit\Entities\TransitContainer;
use Modules\Transit\Entities\TransitCost;
use Modules\Transit\Entities\TransitDeclaration;
use Modules\Transit\Entities\TransitDocument;
use Modules\Transit\Entities\TransitDossier;
use Modules\Transit\Entities\TransitLiquidationLine;
use Modules\Transit\Entities\TransitParty;
use Modules\Transit\Services\Accounting\TransitAccountingService;

class TransitDossierController extends Controller
{
    public function index(Request $request)
    {
        $query = TransitDossier::with(['customer', 'assignee'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('reference_no', 'like', "%{$q}%")
                    ->orWhere('bl_number', 'like', "%{$q}%")
                    ->orWhere('regime', 'like', "%{$q}%")
                    ->orWhere('vessel_name', 'like', "%{$q}%");
            });
        }

        $dossiers = $query->paginate(20)->withQueryString();
        $statuses = config('transit.dossier_statuses');

        return view('transit::backend.dossiers.index', compact('dossiers', 'statuses'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $currencies = Currency::orderBy('id')->get(['id', 'name', 'code']);
        $types = config('transit.dossier_types');
        $statuses = config('transit.dossier_statuses');
        $transportModes = config('transit.transport_modes');

        return view('transit::backend.dossiers.create', compact('customers', 'users', 'currencies', 'types', 'statuses', 'transportModes'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['reference_no'] = ($data['reference_no'] ?? null) ?: $this->nextReference();
        $data['created_by'] = auth()->id();
        $data['container_count'] = (int) ($data['container_count'] ?? 0);
        $data['opened_at'] = $data['opened_at'] ?? now()->toDateString();

        $dossier = TransitDossier::create($data);
        $this->logActivity($dossier, 'created', __('Dossier de transit créé.'));

        return redirect()->route('transit.dossiers.show', $dossier)
            ->with('message', __('Dossier de transit créé avec succès.'));
    }

    public function show(TransitDossier $dossier)
    {
        $dossier->load([
            'customer', 'assignee', 'containers', 'declarations.liquidationLines.chargeType',
            'documents.uploader', 'costs.supplier', 'project', 'sale',
            'parties', 'activities.user',
        ]);
        $statuses = config('transit.dossier_statuses');
        $documentTypes = config('transit.document_types');
        $costTypes = config('transit.cost_types');
        $partyRoles = config('transit.party_roles');
        $chargeTypes = TransitChargeType::where('is_active', true)->orderBy('sort_order')->get();

        return view('transit::backend.dossiers.show', compact(
            'dossier', 'statuses', 'documentTypes', 'costTypes', 'partyRoles', 'chargeTypes'
        ));
    }

    public function edit(TransitDossier $dossier)
    {
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $currencies = Currency::orderBy('id')->get(['id', 'name', 'code']);
        $types = config('transit.dossier_types');
        $statuses = config('transit.dossier_statuses');
        $transportModes = config('transit.transport_modes');

        return view('transit::backend.dossiers.edit', compact('dossier', 'customers', 'users', 'currencies', 'types', 'statuses', 'transportModes'));
    }

    public function update(Request $request, TransitDossier $dossier)
    {
        $data = $this->validated($request, $dossier);
        $data['updated_by'] = auth()->id();

        $oldStatus = $dossier->status;
        $dossier->update($data);

        if (isset($data['status']) && $data['status'] !== $oldStatus) {
            $this->logActivity($dossier, 'status_changed', __('Statut modifié : :from → :to', [
                'from' => config('transit.dossier_statuses.' . $oldStatus, $oldStatus),
                'to' => $dossier->statusLabel(),
            ]));

            $accounting = app(TransitAccountingService::class);
            if ($dossier->status === 'invoiced') {
                $accounting->postDossierInvoice($dossier);
            } elseif ($dossier->status === 'cancelled') {
                $accounting->reverseDossierInvoice($dossier);
            }
        }

        return redirect()->route('transit.dossiers.show', $dossier)
            ->with('message', __('Dossier de transit mis à jour.'));
    }

    public function updateStatus(Request $request, TransitDossier $dossier)
    {
        $data = $request->validate([
            'status' => 'required|string|max:40',
            'reason' => 'nullable|string|max:1000',
        ]);

        $statuses = array_keys(config('transit.dossier_statuses'));
        abort_unless(in_array($data['status'], $statuses, true), 422);

        $reason = $data['reason'] ?? null;

        if (in_array($data['status'], ['on_hold', 'cancelled'], true) && blank($reason)) {
            return back()->withErrors(['reason' => __('Un motif est obligatoire pour ce statut.')]);
        }

        $oldStatus = $dossier->status;
        $dossier->update([
            'status' => $data['status'],
            'cancellation_reason' => $data['status'] === 'cancelled' ? $reason : $dossier->cancellation_reason,
            'cleared_at' => $data['status'] === 'cleared' ? ($dossier->cleared_at ?? now()->toDateString()) : $dossier->cleared_at,
            'delivered_at' => $data['status'] === 'delivered' ? ($dossier->delivered_at ?? now()->toDateString()) : $dossier->delivered_at,
            'closed_at' => $data['status'] === 'closed' ? ($dossier->closed_at ?? now()) : $dossier->closed_at,
            'updated_by' => auth()->id(),
        ]);

        $this->logActivity($dossier, 'status_changed', trim(
            __('Statut modifié : :from → :to', [
                'from' => config('transit.dossier_statuses.' . $oldStatus, $oldStatus),
                'to' => $dossier->statusLabel(),
            ]) . ($reason ? ' (' . $reason . ')' : '')
        ));

        $accounting = app(TransitAccountingService::class);
        if ($data['status'] === 'invoiced') {
            $accounting->postDossierInvoice($dossier->fresh());
        } elseif ($data['status'] === 'cancelled') {
            $accounting->reverseDossierInvoice($dossier->fresh());
        }

        return back()->with('message', __('Statut du dossier mis à jour.'));
    }

    public function destroy(TransitDossier $dossier)
    {
        $dossier->delete();

        return redirect()->route('transit.dossiers.index')
            ->with('message', __('Dossier de transit supprimé.'));
    }

    // -----------------------------------------------------------------
    // Parties prenantes
    // -----------------------------------------------------------------
    public function storeParty(Request $request, TransitDossier $dossier)
    {
        $data = $request->validate([
            'party_role' => 'required|string|max:30',
            'name' => 'required|string|max:191',
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:120',
            'tax_id' => 'nullable|string|max:40',
        ]);

        $dossier->parties()->create($data + ['dossier_id' => $dossier->id]);
        $this->logActivity($dossier, 'party_added', __('Partie ajoutée : :name (:role)', [
            'name' => $data['name'],
            'role' => config('transit.party_roles.' . $data['party_role'], $data['party_role']),
        ]));

        return back()->with('message', __('Partie enregistrée.'));
    }

    public function destroyParty(TransitDossier $dossier, TransitParty $party)
    {
        abort_unless((int) $party->dossier_id === (int) $dossier->id, 404);
        $party->delete();

        return back()->with('message', __('Partie supprimée.'));
    }

    // -----------------------------------------------------------------
    // Conteneurs
    // -----------------------------------------------------------------
    public function storeContainer(Request $request, TransitDossier $dossier)
    {
        $data = $request->validate([
            'container_no' => 'required|string|max:191',
            'size' => 'nullable|string|max:20',
            'seal_no' => 'nullable|string|max:191',
            'weight' => 'nullable|numeric|min:0',
            'status' => 'nullable|string|max:40',
        ]);

        $dossier->containers()->create($data + ['status' => $data['status'] ?? 'expected']);
        $dossier->update(['container_count' => $dossier->containers()->count()]);
        $this->logActivity($dossier, 'container_added', __('Conteneur ajouté : :no', ['no' => $data['container_no']]));

        return back()->with('message', __('Conteneur ajouté.'));
    }

    public function destroyContainer(TransitDossier $dossier, TransitContainer $container)
    {
        abort_unless((int) $container->dossier_id === (int) $dossier->id, 404);
        $container->delete();
        $dossier->update(['container_count' => $dossier->containers()->count()]);

        return back()->with('message', __('Conteneur supprimé.'));
    }

    // -----------------------------------------------------------------
    // Déclarations douanières
    // -----------------------------------------------------------------
    public function storeDeclaration(Request $request, TransitDossier $dossier)
    {
        $data = $request->validate([
            'declaration_no' => 'nullable|string|max:191',
            'customs_office' => 'nullable|string|max:191',
            'regime_code' => 'nullable|string|max:40',
            'hs_codes' => 'nullable|string',
            'declared_value' => 'nullable|numeric|min:0',
            'duties' => 'nullable|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'liquidation_date' => 'nullable|date',
            'quittance_no' => 'nullable|string|max:191',
            'status' => 'nullable|string|max:40',
        ]);

        $declaration = $dossier->declarations()->create($data + ['status' => $data['status'] ?? 'draft']);
        $dossier->update([
            'duties_amount' => $dossier->declarations()->sum('duties'),
            'taxes_amount' => $dossier->declarations()->sum('taxes'),
        ]);
        $this->logActivity($dossier, 'declaration_added', __('Déclaration enregistrée : :no', ['no' => $declaration->declaration_no ?: '#' . $declaration->id]));

        return back()->with('message', __('Déclaration enregistrée.'));
    }

    public function storeLiquidationLine(Request $request, TransitDossier $dossier, TransitDeclaration $declaration)
    {
        abort_unless((int) $declaration->dossier_id === (int) $dossier->id, 404);

        $data = $request->validate([
            'charge_type_id' => 'nullable|exists:transit_charge_types,id',
            'label' => 'nullable|string|max:191',
            'base_amount' => 'nullable|numeric|min:0',
            'rate' => 'nullable|numeric|min:0',
            'amount' => 'required|numeric|min:0',
        ]);

        $chargeType = isset($data['charge_type_id']) ? TransitChargeType::find($data['charge_type_id']) : null;
        $data['label'] = ($data['label'] ?? null) ?: ($chargeType?->name ?? __('Ligne de liquidation'));

        $line = $declaration->liquidationLines()->create($data);

        $dossier->update([
            'duties_amount' => $dossier->declarations()->sum('duties') + TransitLiquidationLine::whereIn(
                'declaration_id', $dossier->declarations()->pluck('id')
            )->whereHas('chargeType', fn ($q) => $q->where('category', 'customs_duty'))->sum('amount'),
            'taxes_amount' => $dossier->declarations()->sum('taxes') + TransitLiquidationLine::whereIn(
                'declaration_id', $dossier->declarations()->pluck('id')
            )->whereHas('chargeType', fn ($q) => $q->where('category', 'tax'))->sum('amount'),
        ]);

        app(TransitAccountingService::class)->postLiquidationLine($line);

        return back()->with('message', __('Ligne de liquidation ajoutée.'));
    }

    public function destroyLiquidationLine(TransitDossier $dossier, TransitLiquidationLine $line)
    {
        $declaration = $line->declaration;
        abort_unless($declaration && (int) $declaration->dossier_id === (int) $dossier->id, 404);

        app(TransitAccountingService::class)->reverseLiquidationLine($line);
        $line->delete();

        return back()->with('message', __('Ligne de liquidation supprimée.'));
    }

    // -----------------------------------------------------------------
    // Documents
    // -----------------------------------------------------------------
    public function storeDocument(Request $request, TransitDossier $dossier)
    {
        $request->validate([
            'type' => 'required|string|max:40',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt|max:10240',
        ]);

        $file = $request->file('document');
        $dir = 'documents/transit/' . $dossier->id;
        $name = \App\Support\UploadName::stamp() . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path($dir), $name);

        $dossier->documents()->create([
            'type' => $request->type,
            'name' => $file->getClientOriginalName(),
            'file_path' => $dir . '/' . $name,
            'uploaded_by' => auth()->id(),
        ]);
        $this->logActivity($dossier, 'document_added', __('Document ajouté : :name', ['name' => $file->getClientOriginalName()]));

        return back()->with('message', __('Document ajouté au dossier.'));
    }

    public function downloadDocument(TransitDossier $dossier, TransitDocument $document)
    {
        abort_unless((int) $document->dossier_id === (int) $dossier->id, 404);
        $path = public_path($document->file_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $document->name);
    }

    public function destroyDocument(TransitDossier $dossier, TransitDocument $document)
    {
        abort_unless((int) $document->dossier_id === (int) $dossier->id, 404);
        $path = public_path($document->file_path);
        if (is_file($path)) {
            @unlink($path);
        }
        $document->delete();

        return back()->with('message', __('Document supprimé.'));
    }

    // -----------------------------------------------------------------
    // Coûts et débours
    // -----------------------------------------------------------------
    public function storeCost(Request $request, TransitDossier $dossier)
    {
        $data = $request->validate([
            'label' => 'required|string|max:191',
            'type' => 'required|string|max:40',
            'amount' => 'required|numeric|min:0',
            'is_rebilled' => 'nullable|boolean',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);
        $data['is_rebilled'] = $request->boolean('is_rebilled');

        $cost = $dossier->costs()->create($data);
        $dossier->update(['fees_amount' => $dossier->costs()->where('type', 'fees')->sum('amount')]);
        $this->logActivity($dossier, 'cost_added', __('Frais ajouté : :label (:amount FCFA)', [
            'label' => $data['label'],
            'amount' => number_format((float) $data['amount'], 0, ',', ' '),
        ]));

        app(TransitAccountingService::class)->postCost($cost);

        return back()->with('message', __('Frais enregistrés.'));
    }

    public function destroyCost(TransitDossier $dossier, TransitCost $cost)
    {
        abort_unless((int) $cost->dossier_id === (int) $dossier->id, 404);

        app(TransitAccountingService::class)->reverseCost($cost);
        $cost->delete();
        $dossier->update(['fees_amount' => $dossier->costs()->where('type', 'fees')->sum('amount')]);

        return back()->with('message', __('Frais supprimés.'));
    }

    // -----------------------------------------------------------------
    private function validated(Request $request, ?TransitDossier $dossier = null): array
    {
        $unique = 'unique:transit_dossiers,reference_no' . ($dossier ? ',' . $dossier->id : '');

        return $request->validate([
            'reference_no' => 'nullable|string|max:191|' . $unique,
            'customer_id' => 'nullable|exists:customers,id',
            'type' => 'required|string|max:40',
            'transport_mode' => 'nullable|string|max:20',
            'incoterm' => 'nullable|string|max:10',
            'regime' => 'nullable|string|max:191',
            'bl_number' => 'nullable|string|max:191',
            'booking_no' => 'nullable|string|max:60',
            'carrier_name' => 'nullable|string|max:120',
            'vessel_name' => 'nullable|string|max:120',
            'voyage_no' => 'nullable|string|max:40',
            'container_count' => 'nullable|integer|min:0',
            'port_origin' => 'nullable|string|max:191',
            'port_destination' => 'nullable|string|max:191',
            'port_location' => 'nullable|string|max:120',
            'arrival_date' => 'nullable|date',
            'goods_description' => 'nullable|string',
            'hs_code' => 'nullable|string|max:20',
            'package_count' => 'nullable|integer|min:0',
            'gross_weight' => 'nullable|numeric|min:0',
            'volume_cbm' => 'nullable|numeric|min:0',
            'declared_value' => 'nullable|numeric|min:0',
            'invoice_value' => 'nullable|numeric|min:0',
            'freight_value' => 'nullable|numeric|min:0',
            'insurance_value' => 'nullable|numeric|min:0',
            'customs_value_xof' => 'nullable|numeric|min:0',
            'estimated_charges_amount' => 'nullable|numeric|min:0',
            'currency_id' => 'nullable|exists:currencies,id',
            'exchange_rate' => 'nullable|numeric|gt:0',
            'status' => 'required|string|max:40',
            'priority' => 'nullable|string|max:20',
            'progress' => 'nullable|integer|min:0|max:100',
            'assigned_to' => 'nullable|exists:users,id',
            'project_id' => 'nullable|exists:projects,id',
            'opened_at' => 'nullable|date',
            'expected_clearance_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
    }

    private function logActivity(TransitDossier $dossier, string $action, ?string $description = null): void
    {
        TransitActivity::create([
            'dossier_id' => $dossier->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
        ]);
    }

    private function nextReference(): string
    {
        $prefix = 'TR-' . date('Ymd') . '-';
        $last = TransitDossier::withTrashed()->where('reference_no', 'like', $prefix . '%')->orderByDesc('id')->value('reference_no');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
