<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Contact;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\Source;
use Modules\Crm\Enums\LeadStatus;
use Modules\Crm\Services\CrmConversionService;
use Modules\Crm\Services\CrmReferenceService;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $query = Lead::visibleTo(auth()->user())
            ->with(['source', 'owner', 'customer'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('source_id')) {
            $query->where('source_id', $request->input('source_id'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->input('owner_id'));
        }
        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($sub) use ($term) {
                $sub->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $leads = $query->paginate(config('crm.pagination', 20))->withQueryString();
        $sources = Source::orderBy('name')->get();
        $owners = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $statuses = LeadStatus::options();

        return view('crm::backend.leads.index', compact('leads', 'sources', 'owners', 'statuses'));
    }

    public function create()
    {
        $sources = Source::where('is_active', true)->orderBy('name')->get();
        $owners = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $statuses = collect(LeadStatus::options())->except(LeadStatus::Converted->value)->all();

        return view('crm::backend.leads.create', compact('sources', 'owners', 'statuses'));
    }

    public function store(Request $request, CrmReferenceService $references)
    {
        $data = $this->validated($request);

        if ($duplicates = $this->duplicates($data)) {
            if (!$request->boolean('allow_duplicate')) {
                return back()->withInput()->withErrors([
                    'duplicate' => 'Doublon potentiel détecté : ' . implode(', ', $duplicates)
                        . '. Cochez « créer malgré tout » pour continuer.',
                ]);
            }
        }

        if (($data['status'] ?? null) === LeadStatus::Converted->value) {
            return back()->withInput()->withErrors([
                'status' => 'Utilisez l\'action de conversion pour convertir un prospect en client.',
            ]);
        }

        $data['code'] = $references->nextLeadCode();
        $data['owner_id'] = $data['owner_id'] ?? auth()->id();
        $data['status'] = $data['status'] ?? LeadStatus::New->value;
        $data['created_by'] = auth()->id();

        $lead = Lead::create($data);

        return redirect()->route('crm.leads.show', $lead)
            ->with('message', 'Prospect ' . $lead->code . ' créé.');
    }

    public function show(Lead $lead)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $lead->load([
            'source', 'owner', 'customer', 'contacts', 'convertedBy',
            'activities.user', 'opportunities.stage',
        ]);

        $activityTypes = \Modules\Crm\Enums\ActivityType::options();
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);

        return view('crm::backend.leads.show', compact('lead', 'activityTypes', 'users'));
    }

    public function edit(Lead $lead)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $sources = Source::where('is_active', true)->orderBy('name')->get();
        $owners = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $statuses = collect(LeadStatus::options())->except(LeadStatus::Converted->value)->all();

        return view('crm::backend.leads.edit', compact('lead', 'sources', 'owners', 'statuses'));
    }

    public function update(Request $request, Lead $lead)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $data = $this->validated($request, $lead);

        if ($lead->isConverted()) {
            unset($data['status']);
        } elseif (($data['status'] ?? null) === LeadStatus::Converted->value) {
            return back()->withInput()->withErrors([
                'status' => 'Utilisez l\'action de conversion pour convertir un prospect en client.',
            ]);
        }

        $data['owner_id'] = $data['owner_id'] ?? $lead->owner_id;

        if ($duplicates = $this->duplicates($data, $lead)) {
            if (!$request->boolean('allow_duplicate')) {
                return back()->withInput()->withErrors([
                    'duplicate' => 'Doublon potentiel détecté : ' . implode(', ', $duplicates)
                        . '. Cochez « enregistrer malgré tout » pour continuer.',
                ]);
            }
        }

        $data['updated_by'] = auth()->id();
        $lead->update($data);

        return redirect()->route('crm.leads.show', $lead)->with('message', 'Prospect mis à jour.');
    }

    public function destroy(Lead $lead)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $lead->delete();

        return redirect()->route('crm.leads.index')->with('message', 'Prospect supprimé.');
    }

    public function convert(Request $request, Lead $lead, CrmConversionService $conversion)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $data = $request->validate([
            'create_opportunity' => 'nullable|boolean',
            'opportunity_name' => 'nullable|string|max:191',
            'amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $result = $conversion->convertLead(
                $lead,
                $request->boolean('create_opportunity'),
                $data['opportunity_name'] ?? null,
                (float) ($data['amount'] ?? 0),
                auth()->user()
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        $message = $result['already']
            ? 'Ce prospect est déjà converti.'
            : 'Prospect converti en client.';

        if ($result['opportunity']) {
            $message .= ' Opportunité ' . $result['opportunity']->code . ' créée.';
        }

        return redirect()->route('crm.leads.show', $lead)->with('message', $message);
    }

    public function storeContact(Request $request, Lead $lead)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);

        $data = $request->validate([
            'name' => 'required|string|max:191',
            'job_title' => 'nullable|string|max:191',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:40',
            'is_primary' => 'nullable|boolean',
        ]);

        $isPrimary = $request->boolean('is_primary');
        if ($isPrimary) {
            $lead->contacts()->update(['is_primary' => false]);
        }

        $lead->contacts()->create([
            'name' => $data['name'],
            'job_title' => $data['job_title'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_primary' => $isPrimary,
        ]);

        return back()->with('message', 'Contact ajouté au prospect.');
    }

    public function destroyContact(Lead $lead, Contact $contact)
    {
        abort_unless($lead->isVisibleTo(auth()->user()), 403);
        abort_unless(
            (int) $contact->contactable_id === (int) $lead->id
            && $contact->contactable_type === $lead->getMorphClass(),
            404
        );

        $contact->delete();

        return back()->with('message', 'Contact supprimé.');
    }

    private function validated(Request $request, ?Lead $lead = null): array
    {
        $request->validate(['allow_duplicate' => 'nullable|boolean']);

        return $request->validate([
            'name' => 'required|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'contact_name' => 'nullable|string|max:191',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:40',
            'whatsapp' => 'nullable|string|max:40',
            'source_id' => 'nullable|exists:crm_sources,id',
            'owner_id' => 'nullable|exists:users,id',
            'status' => 'nullable|in:new,contacted,qualified,unqualified,converted',
            'score' => 'nullable|integer|min:0|max:1000',
            'notes' => 'nullable|string',
        ]);
    }

    /**
     * Détection de doublons sur email / téléphone (R-CRM-01).
     */
    private function duplicates(array $data, ?Lead $lead = null): array
    {
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $whatsapp = trim((string) ($data['whatsapp'] ?? ''));

        if ($email === '' && $phone === '' && $whatsapp === '') {
            return [];
        }

        $matches = [];

        $leadQuery = Lead::query();
        if ($lead) {
            $leadQuery->whereKeyNot($lead->id);
        }
        $leadQuery->where(function ($query) use ($email, $phone, $whatsapp) {
            if ($email !== '') {
                $query->orWhere('email', $email);
            }
            if ($phone !== '') {
                $query->orWhere('phone', $phone)->orWhere('whatsapp', $phone);
            }
            if ($whatsapp !== '') {
                $query->orWhere('phone', $whatsapp)->orWhere('whatsapp', $whatsapp);
            }
        });

        foreach ($leadQuery->limit(3)->get() as $match) {
            $matches[] = 'Prospect ' . $match->code . ' (' . $match->name . ')';
        }

        $customerQuery = Customer::query()->where(function ($query) use ($email, $phone, $whatsapp) {
            if ($email !== '') {
                $query->orWhere('email', $email);
            }
            if ($phone !== '') {
                $query->orWhere('phone_number', $phone)->orWhere('wa_number', $phone);
            }
            if ($whatsapp !== '') {
                $query->orWhere('phone_number', $whatsapp)->orWhere('wa_number', $whatsapp);
            }
        });

        foreach ($customerQuery->limit(3)->get() as $match) {
            $matches[] = 'Client ' . ($match->company_name ?: $match->name);
        }

        return $matches;
    }
}
