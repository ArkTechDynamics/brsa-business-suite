<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Portal\Services\CustomerAccountService;
use Modules\Portal\Services\DmsDocumentService;
use Modules\Portal\Services\PortalContext;

class DashboardController extends Controller
{
    public function index(
        PortalContext $context,
        CustomerAccountService $accounts,
        DmsDocumentService $documents
    ) {
        $customer = $context->customerOrFail();

        return view('portal::portal.dashboard', [
            'customer' => $customer,
            'summary' => $accounts->summary($customer),
            'openDossiers' => $accounts->openTransitDossiers($customer, 5),
            'upcomingSales' => $accounts->upcomingDueSales($customer, 5),
            'openTickets' => $accounts->openTickets($customer, 5),
            'documentCount' => $documents->countForCustomer($customer),
        ]);
    }
}
