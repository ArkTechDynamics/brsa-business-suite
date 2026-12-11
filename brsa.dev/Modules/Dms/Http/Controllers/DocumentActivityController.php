<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentActivity;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Services\DocumentAccessService;

class DocumentActivityController extends Controller
{
    public function __construct(private DocumentAccessService $access)
    {
    }

    public function index(Request $request)
    {
        $query = DocumentActivity::query()->with(['document', 'actor']);

        // Un rôle qui n'administre pas la GED ne voit que l'audit des
        // documents auxquels il a accès (R-GED-03).
        if (! $request->user()->can('dms-settings-manage')) {
            $visible = Document::query()->select('id');
            $this->access->applyVisibility($visible, $request->user());
            $query->whereIn('document_id', $visible);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->whereHas('document', function ($sub) use ($q) {
                $sub->withTrashed()->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('original_name', 'like', "%{$q}%");
                });
            });
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        return view('dms::backend.activity.index', [
            'activities' => $query->latest('id')->paginate(30)->withQueryString(),
            'actions' => ActivityAction::cases(),
        ]);
    }
}
