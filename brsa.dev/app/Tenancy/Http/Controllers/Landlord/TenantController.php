<?php

namespace App\Tenancy\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Tenancy\Billing\SubscriptionBillingService;
use App\Tenancy\Models\AuditLog;
use App\Tenancy\Models\Tenant;
use Illuminate\Http\Request;

/**
 * Administration des tenants depuis la plateforme centrale.
 */
class TenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::query()->with(['domains', 'plan'])->orderBy('id')->get();

        $stats = [
            'total' => $tenants->count(),
            'active' => $tenants->where('status', 'active')->count(),
            'pending' => $tenants->whereIn('status', ['pending', 'provisioning'])->count(),
            'suspended' => $tenants->where('status', 'suspended')->count(),
        ];

        return view('landlord.tenants.index', compact('tenants', 'stats'));
    }

    public function show(Tenant $tenant)
    {
        $tenant->load(['domains', 'plan', 'subscriptions', 'invoices', 'provisioningRuns']);

        return view('landlord.tenants.show', compact('tenant'));
    }

    public function suspend(Request $request, Tenant $tenant)
    {
        $tenant->update(['status' => 'suspended']);

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'central_admin',
            'actor_id' => auth('central')->id(),
            'action' => 'tenant.suspended',
            'payload' => ['reason' => $request->input('reason')],
            'created_at' => now(),
        ]);

        return back()->with('message', __('Tenant suspendu.'));
    }

    public function activate(Tenant $tenant)
    {
        $tenant->update(['status' => 'active']);

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'central_admin',
            'actor_id' => auth('central')->id(),
            'action' => 'tenant.activated',
            'created_at' => now(),
        ]);

        return back()->with('message', __('Tenant réactivé.'));
    }

    public function generateInvoice(Tenant $tenant, SubscriptionBillingService $billing)
    {
        $invoice = $billing->generateInvoice($tenant, now()->format('Y-m'));

        return back()->with('message', __('Facture :number générée (:total XOF).', [
            'number' => $invoice->number,
            'total' => number_format((float) $invoice->total, 0, ',', ' '),
        ]));
    }

    /**
     * Lance le provisioning de la base du tenant en tâche de fond.
     *
     * La commande `tenancy:provision` est idempotente et journalise son
     * avancement dans `provisioning_runs` : l'opérateur peut suivre et relancer.
     */
    public function provision(Tenant $tenant)
    {
        if (! in_array($tenant->status, ['pending', 'provisioning'], true)) {
            return back()->withErrors([
                'provision' => __('Ce tenant n\'est pas en attente de provisioning.'),
            ]);
        }

        // Exécution synchrone : la commande est idempotente et journalise son
        // état dans provisioning_runs. En production, la basculer sur une file
        // de travaux dédiée (Supervisor) plutôt que la requête HTTP.
        @set_time_limit(0);
        $exit = \Illuminate\Support\Facades\Artisan::call('tenancy:provision', ['id' => $tenant->id]);

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'central_admin',
            'actor_id' => auth('central')->id(),
            'action' => 'tenant.provisioning_requested',
            'payload' => ['exit' => $exit],
            'created_at' => now(),
        ]);

        if ($exit !== 0) {
            return back()->withErrors(['provision' => __('Provisioning en échec : consultez les runs ci-dessous et les logs.')]);
        }

        return back()->with('message', __('Provisioning terminé. Vous pouvez maintenant activer le tenant.'));
    }
}
