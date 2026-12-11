<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Enums\AcceptanceStatus;
use Modules\Construction\Enums\AcceptanceType;
use Modules\Construction\Enums\DailyReportStatus;
use Modules\Construction\Enums\PhaseStatus;
use Modules\Construction\Enums\ReserveSeverity;
use Modules\Construction\Enums\ReserveStatus;
use Modules\Construction\Enums\SiteStatus;
use Modules\Construction\Enums\StatementStatus;
use Modules\Construction\Enums\SubcontractStatus;
use Modules\Construction\Enums\VariationOrderStatus;
use Modules\Construction\Services\ConstructionProgressService;
use Modules\Construction\Services\ConstructionSiteService;
use Modules\Project\Entities\Project;

class ConstructionSiteController extends Controller
{
    public function __construct(
        private ConstructionSiteService $siteService,
        private ConstructionProgressService $progress
    ) {
    }

    public function index(Request $request)
    {
        $query = ConstructionSite::with(['customer', 'manager', 'project'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%");
            });
        }

        $sites = $query->paginate(20)->withQueryString();
        $statuses = SiteStatus::labels();
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $summaries = [];
        foreach ($sites as $site) {
            $summaries[$site->id] = $this->progress->summary($site);
        }

        return view('construction::backend.sites.index', compact('sites', 'statuses', 'customers', 'summaries'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $managers = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $projects = Project::orderByDesc('id')->limit(300)->get(['id', 'title']);
        $countries = \App\Models\Country::orderBy('name')->get(['id', 'name']);
        $siteTypes = config('construction.site_types');
        $statuses = SiteStatus::labels();

        return view('construction::backend.sites.create', compact('customers', 'managers', 'projects', 'countries', 'siteTypes', 'statuses'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // Le statut initial est toujours « brouillon » ; les changements passent
        // ensuite par le workflow contrôlé (patch sites/{site}/status).
        $data['status'] = SiteStatus::Draft->value;

        $site = $this->siteService->create($data);

        return redirect()->route('construction.sites.show', $site)
            ->with('message', __('Chantier créé avec succès.'));
    }

    public function show(ConstructionSite $site)
    {
        $relations = [
            'project', 'customer', 'manager', 'contract', 'lots', 'priceScheduleItems.lot',
            'metreLines.lot', 'metreLines.priceScheduleItem', 'phases.lot', 'dailyReports.submitter', 'statements.lines',
            'subcontracts.supplier', 'costs.supplier', 'equipmentAssignments.operator',
            'laborLogs.employee', 'reserves.statement', 'acceptances', 'variationOrders.approver',
        ];
        if (Schema::hasTable('assets')) {
            $relations[] = 'equipmentAssignments.asset';
        }
        $site->load($relations);

        $progressSummary = $this->progress->summary($site);

        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $suppliers = Supplier::orderBy('name')->get(['id', 'name', 'company_name']);
        $employees = Employee::where('is_active', 1)->orderBy('name')->get(['id', 'name']);
        $assets = Schema::hasTable('assets')
            ? \Modules\Asset\Entities\Asset::orderBy('name')->get(['id', 'name', 'code'])
            : collect();
        $sales = $site->customer_id
            ? Sale::where('customer_id', $site->customer_id)->orderByDesc('id')->limit(50)->get(['id', 'reference_no', 'grand_total', 'payment_status'])
            : collect();

        $siteTypes = config('construction.site_types');
        $contractTypes = config('construction.contract_types');
        $lotStatuses = config('construction.lot_statuses');
        $metreTypes = config('construction.metre_types');
        $units = config('construction.units');
        $costTypes = config('construction.cost_types');
        $costSourceTypes = config('construction.cost_source_types');
        $weatherConditions = config('construction.weather_conditions');

        $statuses = SiteStatus::labels();
        $statementStatuses = StatementStatus::labels();
        $phaseStatuses = PhaseStatus::labels();
        $dailyStatuses = DailyReportStatus::labels();
        $subcontractStatuses = SubcontractStatus::labels();
        $variationStatuses = VariationOrderStatus::labels();
        $reserveSeverities = ReserveSeverity::labels();
        $reserveStatuses = ReserveStatus::labels();
        $acceptanceTypes = AcceptanceType::labels();
        $acceptanceStatuses = AcceptanceStatus::labels();

        $bpuItems = $site->priceScheduleItems;
        $lots = $site->lots;

        return view('construction::backend.sites.show', compact(
            'site', 'progressSummary', 'users', 'suppliers', 'employees', 'assets', 'sales',
            'siteTypes', 'contractTypes', 'lotStatuses', 'metreTypes', 'units', 'costTypes',
            'costSourceTypes', 'weatherConditions', 'statuses', 'statementStatuses', 'phaseStatuses',
            'dailyStatuses', 'subcontractStatuses', 'variationStatuses', 'reserveSeverities',
            'reserveStatuses', 'acceptanceTypes', 'acceptanceStatuses', 'bpuItems', 'lots'
        ));
    }

    public function edit(ConstructionSite $site)
    {
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $managers = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $projects = Project::orderByDesc('id')->limit(300)->get(['id', 'title']);
        $countries = \App\Models\Country::orderBy('name')->get(['id', 'name']);
        $siteTypes = config('construction.site_types');
        $statuses = SiteStatus::labels();

        return view('construction::backend.sites.edit', compact('site', 'customers', 'managers', 'projects', 'countries', 'siteTypes', 'statuses'));
    }

    public function update(Request $request, ConstructionSite $site)
    {
        $data = $this->validated($request, $site);
        $this->siteService->update($site, $data);

        return redirect()->route('construction.sites.show', $site)
            ->with('message', __('Chantier mis à jour.'));
    }

    public function destroy(ConstructionSite $site)
    {
        $this->siteService->delete($site);

        return redirect()->route('construction.sites.index')
            ->with('message', __('Chantier supprimé.'));
    }

    public function status(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'status' => 'required|string',
            'reason' => 'nullable|string|max:1000',
        ]);

        $target = SiteStatus::tryFrom($data['status']);
        if (! $target) {
            throw ValidationException::withMessages(['status' => __('Statut inconnu.')]);
        }

        $this->siteService->transition($site, $target, $data['reason'] ?? null);

        return redirect()->route('construction.sites.show', $site)
            ->with('message', __('Statut du chantier mis à jour : :status.', ['status' => $target->label()]));
    }

    private function validated(Request $request, ?ConstructionSite $site = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'project_id' => 'nullable|exists:projects,id|unique:construction_sites,project_id' . ($site ? ',' . $site->id : ''),
            'customer_id' => 'nullable|exists:customers,id',
            'site_type' => 'required|string|max:30',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:80',
            'country_id' => 'nullable|exists:countries,id',
            'start_date' => 'required|date',
            'planned_end_date' => 'required|date|after_or_equal:start_date',
            'contract_amount' => 'nullable|numeric|min:0',
            'budget_amount' => 'nullable|numeric|min:0',
            'retention_rate' => 'nullable|numeric|min:0|max:100',
            'advance_rate' => 'nullable|numeric|min:0|max:100',
            'manager_id' => 'nullable|exists:users,id',
            'engineer_name' => 'nullable|string|max:120',
            'architect_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
        ]);
    }
}
