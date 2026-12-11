<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\Document;
use Modules\Portal\Services\DmsDocumentService;
use Modules\Portal\Services\PortalContext;

class DocumentController extends Controller
{
    public function index(PortalContext $context, DmsDocumentService $documents)
    {
        $customer = $context->customerOrFail();

        return view('portal::portal.documents.index', [
            'customer' => $customer,
            'documents' => $documents->forCustomer($customer, (int) config('portal.per_page', 15)),
        ]);
    }

    public function download(Document $document, PortalContext $context, DmsDocumentService $documents)
    {
        $customer = $context->customerOrFail();
        abort_unless($documents->canAccess($customer, $document), 404);

        return $documents->download($document);
    }
}
