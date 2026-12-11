<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\LostReason;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Entities\Source;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Enums\ActivityType;
use Modules\Crm\Enums\OpportunityStatus;
use Modules\Crm\Services\CrmConversionService;
use Modules\Crm\Services\CrmPipelineService;
use Modules\Crm\Services\CrmReferenceService;
use Modules\Crm\Support\CrmAccess;

class OpportunityController extends Controller
{
    public function index(Request $request)
    {
        $query = Opportunity::visibleTo(auth()->user())
            ->with(['stage.pipeline', 'owner', 'customer', 'lead'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->input('stage_id'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->input('owner_id'));
        }
        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($sub) use ($term) {
                $sub->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%");
            });
        }

        $opportunities = $query->paginate(config('crm.pagination', 20))->withQueryString();
        $stages = Stage::with('pipeline')->where('is_active', true)->orderBy('pipeline_id')->orderBy('sort_order')->get();
        $owners = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $statuses = OpportunityStatus::options();

        return view('crm::backend.opportunities.index', compact('opportunities', 'stages', 'owners', 'statuses'));
    }

    public function create()
    {
        $pipelines = $this->pipelines();
        $leads = Lead::visibleTo(auth()->user())->orderBy('name')->get(['id', 'code', 'name']);
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $currencies = Currency::orderBy('id')->get(['id', 'name', 'code']);
        $sources = Source::where('is_active', true)->orderBy('name')->get();
        $lostReasons = LostReason::where('is_active', true)->orderBy('name')->get();

        return view('crm::backend.opportunities.create', compact(
            'pipelines', 'leads', 'customers', 'users', 'currencies', 'sources', 'lostReasons'
        ));
    }

    public function store(
        Request $request,
        CrmReferenceService $references,
        CrmPipelineService $pipelineService
    ) {
        $data = $this->validated($request);
        $stage = Stage::findOrFail($data['stage_id']);

        $data['code'] = $references->nextOpportunityCode();
        $data['owner_id'] = $data['owner_id'] ?? auth()->id();
        $data['amount'] = (float) ($data['amount'] ?? 0);
        $data['exchange_rate'] = (float) ($data['exchange_rate'] ?? 1);
        $data['amount_xof'] = round($data['amount'] * $data['exchange_rate'], 4);
        $data['probability'] = $data['probability'] ?? (int) $stage->probability;
        $data['created_by'] = auth()->id();
        $lostReasonId = isset($data['lost_reason_id']) ? (int) $data['lost_reason_id'] : null;

        try {
            $opportunity = DB::transaction(function () use ($data, $stage, $lostReasonId, $pipelineService) {
                $draft = new Opportunity($data);
                $draft->status = OpportunityStatus::Open->value;
                $pipelineService->validateTransition($draft, $stage, $lostReasonId, auth()->user(), false);

                $data['stage_id'] = $stage->id;
                $data['status'] = $stage->type;
                $data['won_at'] = $stage->type === 'won' ? now() : null;
                $data['lost_at'] = $stage->type === 'lost' ? now() : null;
                $data['lost_reason_id'] = $stage->type === 'lost' ? $lostReasonId : null;
                $data['stage_changed_at'] = now();

                $opportunity = Opportunity::create($data);
                $pipelineService->recordInitialStage($opportunity, $stage, auth()->user(), 'Création de l\'opportunité');

                return $opportunity;
            });
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return redirect()->route('crm.opportunities.show', $opportunity)
            ->with('message', 'Opportunité ' . $opportunity->code . ' créée.');
    }

    public function show(Opportunity $opportunity)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);

        $opportunity->load([
            'pipeline', 'stage', 'lead', 'customer', 'owner', 'source', 'lostReason',
            'quotation', 'sale',
            'stageHistories.fromStage', 'stageHistories.toStage', 'stageHistories.changedBy',
            'activities.user', 'contacts',
        ]);

        $stages = $opportunity->pipeline
            ? $opportunity->pipeline->stages()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();
        $lostReasons = LostReason::where('is_active', true)->orderBy('name')->get();
        $activityTypes = ActivityType::options();
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);

        return view('crm::backend.opportunities.show', compact(
            'opportunity', 'stages', 'lostReasons', 'activityTypes', 'users'
        ));
    }

    public function edit(Opportunity $opportunity)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);

        $pipelines = $this->pipelines();
        $leads = Lead::visibleTo(auth()->user())->orderBy('name')->get(['id', 'code', 'name']);
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $currencies = Currency::orderBy('id')->get(['id', 'name', 'code']);
        $sources = Source::where('is_active', true)->orderBy('name')->get();
        $lostReasons = LostReason::where('is_active', true)->orderBy('name')->get();

        return view('crm::backend.opportunities.edit', compact(
            'opportunity', 'pipelines', 'leads', 'customers', 'users', 'currencies', 'sources', 'lostReasons'
        ));
    }

    public function update(Request $request, Opportunity $opportunity, CrmPipelineService $pipelineService)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);

        $data = $this->validated($request);
        $stage = Stage::findOrFail($data['stage_id']);
        if (array_key_exists('amount', $data)) {
            $data['amount'] = (float) ($data['amount'] ?? 0);
        }
        if (array_key_exists('exchange_rate', $data)) {
            $data['exchange_rate'] = (float) ($data['exchange_rate'] ?? 1);
        }
        $data['amount_xof'] = round(
            (float) ($data['amount'] ?? $opportunity->amount) * (float) ($data['exchange_rate'] ?? $opportunity->exchange_rate),
            4
        );
        $data['updated_by'] = auth()->id();

        $data['owner_id'] = $data['owner_id'] ?? $opportunity->owner_id;
        if (($data['probability'] ?? null) === null) {
            unset($data['probability']);
        }
        if ($opportunity->status === OpportunityStatus::Lost->value && empty($data['lost_reason_id'])) {
            unset($data['lost_reason_id']);
        }

        try {
            DB::transaction(function () use ($opportunity, $data, $stage, $pipelineService) {
                if ((int) $opportunity->stage_id !== (int) $stage->id) {
                    $lostReasonId = isset($data['lost_reason_id']) ? (int) $data['lost_reason_id'] : null;
                    $payload = collect($data)
                        ->except(['stage_id', 'probability', 'lost_reason_id'])
                        ->all();
                    $opportunity->update($payload);
                    $pipelineService->applyStage(
                        $opportunity,
                        $stage,
                        $lostReasonId,
                        auth()->user(),
                        'Changement d\'étape depuis la fiche opportunité'
                    );
                } else {
                    $opportunity->update($data);
                }
            });
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return redirect()->route('crm.opportunities.show', $opportunity)
            ->with('message', 'Opportunité mise à jour.');
    }

    public function destroy(Opportunity $opportunity)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);

        if (!$opportunity->isOpen() && !CrmAccess::isAdmin(auth()->user())) {
            return back()->with('not_permitted', 'Une opportunité gagnée ou perdue ne peut être supprimée que par un administrateur.');
        }

        $opportunity->delete();

        return redirect()->route('crm.opportunities.index')->with('message', 'Opportunité supprimée.');
    }

    public function quotation(Request $request, Opportunity $opportunity, CrmConversionService $conversion)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);
        abort_unless($request->user()->can('quotes-add'), 403);

        try {
            $result = $conversion->createQuotation($opportunity, $request->user());
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        $message = $result['created']
            ? 'Devis ' . $result['quotation']->reference_no . ' créé depuis l\'opportunité.'
            : 'Un devis est déjà lié à cette opportunité.';

        $redirect = $request->user()->can('quotes-edit')
            ? route('quotations.edit', $result['quotation']->id)
            : route('quotations.index');

        return redirect($redirect)->with('message', $message);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'pipeline_id' => 'required|exists:crm_pipelines,id',
            'stage_id' => 'required|exists:crm_stages,id',
            'lead_id' => 'nullable|exists:crm_leads,id',
            'customer_id' => 'nullable|exists:customers,id',
            'owner_id' => 'nullable|exists:users,id',
            'amount' => 'nullable|numeric|min:0',
            'currency_id' => 'nullable|exists:currencies,id',
            'exchange_rate' => 'nullable|numeric|gt:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'source_id' => 'nullable|exists:crm_sources,id',
            'lost_reason_id' => 'nullable|exists:crm_lost_reasons,id',
            'description' => 'nullable|string',
        ]);
    }

    private function pipelines()
    {
        return Pipeline::with(['stages' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->get();
    }
}
