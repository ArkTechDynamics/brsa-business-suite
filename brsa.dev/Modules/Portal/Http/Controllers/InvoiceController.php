<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Portal\Services\CustomerAccountService;
use Modules\Portal\Services\OrangeMoneyService;
use Modules\Portal\Services\PortalContext;
use Modules\Portal\Services\WavePaymentService;

class InvoiceController extends Controller
{
    public function index(
        PortalContext $context,
        CustomerAccountService $accounts,
        WavePaymentService $wave,
        OrangeMoneyService $orange
    ) {
        $customer = $context->customerOrFail();

        return view('portal::portal.invoices.index', [
            'customer' => $customer,
            'summary' => $accounts->summary($customer),
            'sales' => $accounts->sales($customer),
            'payments' => $accounts->payments($customer, 10),
            'waveConfigured' => $wave->isConfigured(),
            'orangeConfigured' => $orange->isConfigured(),
        ]);
    }
}
