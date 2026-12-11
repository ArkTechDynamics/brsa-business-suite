<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentActivity;
use Modules\Dms\Entities\DocumentLink;
use Modules\Dms\Entities\DocumentShare;
use Modules\Dms\Entities\DocumentTag;
use Modules\Dms\Entities\DocumentVersion;
use Modules\Dms\Support\MorphTypes;

class DocumentSettingsController extends Controller
{
    public function index()
    {
        return view('dms::backend.settings.index', [
            'stats' => [
                'documents' => Document::count(),
                'trashed' => Document::onlyTrashed()->count(),
                'versions' => DocumentVersion::count(),
                'links' => DocumentLink::count(),
                'shares' => DocumentShare::count(),
                'tags' => DocumentTag::count(),
                'activities' => DocumentActivity::count(),
                'storage' => (int) Document::sum('size_bytes'),
            ],
            'maxSizeKb' => (int) config('dms.max_size_kb', 20480),
            'allowedExtensions' => (array) config('dms.allowed_extensions', []),
            'documentTypes' => (array) config('dms.document_types', []),
            'linkRoles' => (array) config('dms.link_roles', []),
            'linkableTypes' => MorphTypes::linkable(),
            'shareableTypes' => MorphTypes::shareable(),
            'storageDisk' => (string) config('dms.storage_disk', 'documents'),
            'storageRoot' => (string) config('dms.storage_root', 'dms'),
            'permissions' => (array) config('dms.permissions', []),
        ]);
    }
}
