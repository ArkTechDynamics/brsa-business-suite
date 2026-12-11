<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Portal\Services\DmsDocumentService;
use Modules\Portal\Services\PortalContext;

class TransitController extends Controller
{
    public function index(Request $request, PortalContext $context)
    {
        $customer = $context->customerOrFail();
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        abort_unless(class_exists($class) && Schema::hasTable('transit_dossiers'), 404);

        $query = $class::query()
            ->where('customer_id', $customer->id)
            ->where('is_archived', false);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($search) {
                $sub->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('bl_number', 'like', "%{$search}%")
                    ->orWhere('booking_no', 'like', "%{$search}%");
            });
        }

        return view('portal::portal.transit.index', [
            'customer' => $customer,
            'dossiers' => $query->orderByDesc('id')->paginate((int) config('portal.per_page', 15))->withQueryString(),
            'statuses' => (array) config('transit.dossier_statuses', []),
        ]);
    }

    public function show(
        int $dossier,
        PortalContext $context,
        DmsDocumentService $documents,
        \Modules\Portal\Services\WavePaymentService $wave,
        \Modules\Portal\Services\OrangeMoneyService $orange
    ) {
        $customer = $context->customerOrFail();
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        abort_unless(class_exists($class) && Schema::hasTable('transit_dossiers'), 404);

        $dossier = $class::query()
            ->where('customer_id', $customer->id)
            ->with(['containers', 'declarations', 'costs', 'activities', 'sale'])
            ->findOrFail($dossier);

        return view('portal::portal.transit.show', [
            'customer' => $customer,
            'dossier' => $dossier,
            'documents' => $documents->forTransitDossier($customer, $dossier),
            'waveConfigured' => $wave->isConfigured(),
            'orangeConfigured' => $orange->isConfigured(),
        ]);
    }
}
