<?php

namespace Modules\Portal\Services;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentLink;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Accès en lecture seule à la GED pour un client du portail.
 *
 * Règles :
 *  - le document doit être explicitement lié au client, à l'une de ses
 *    factures ou à l'un de ses dossiers de transit ;
 *  - sa confidentialité doit figurer dans portal.documents.visible_confidentialities
 *    ou un partage explicite (utilisateur, rôle, client) doit exister ;
 *  - aucune donnée n'est jamais résolue depuis un identifiant fourni sans
 *    vérification d'appartenance.
 */
class DmsDocumentService
{
    public function forCustomer(Customer $customer, int $perPage = 15): LengthAwarePaginator
    {
        return $this->visibleQuery($customer)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countForCustomer(Customer $customer): int
    {
        return (int) $this->visibleQuery($customer)->count();
    }

    public function forTransitDossier(Customer $customer, mixed $dossier): \Illuminate\Support\Collection
    {
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        if (! class_exists($class) || ! $dossier instanceof $class) {
            return collect();
        }

        return $this->visibleQuery($customer)
            ->whereIn('id', DocumentLink::query()
                ->where('linkable_type', $class)
                ->where('linkable_id', $dossier->id)
                ->select('document_id'))
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    public function canAccess(Customer $customer, Document $document): bool
    {
        return $this->visibleQuery($customer)->whereKey($document->id)->exists();
    }

    public function download(Document $document): StreamedResponse
    {
        $diskName = $document->disk ?: (string) config('portal.documents.disk', 'documents');

        try {
            $disk = Storage::disk($diskName);
        } catch (\Throwable) {
            abort(404, __('Stockage documentaire indisponible.'));
        }

        abort_unless($disk->exists($document->path), 404, __('Fichier introuvable.'));

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function typeLabel(Document $document): string
    {
        $type = (string) $document->document_type;

        return (string) config('dms.document_types.' . $type, $type !== '' ? $type : 'Document');
    }

    private function visibleQuery(Customer $customer): Builder
    {
        $userId = $customer->user_id ? (int) $customer->user_id : null;
        $roleId = $userId ? User::whereKey($userId)->value('role_id') : null;

        return Document::query()
            ->whereIn('id', $this->linkedDocumentIds($customer))
            ->whereIn('status', (array) config('portal.documents.allowed_statuses', ['active']))
            ->where(function (Builder $query) use ($customer, $userId, $roleId) {
                $query->whereIn(
                    'confidentiality',
                    (array) config('portal.documents.visible_confidentialities', ['public'])
                );

                if ($userId) {
                    $query->orWhereExists(fn ($sub) => $this->shareExists($sub, $userId, User::class));
                    $query->orWhereExists(fn ($sub) => $this->shareExists($sub, (int) $customer->id, Customer::class));
                    if ($roleId) {
                        $query->orWhereExists(fn ($sub) => $this->shareExists($sub, (int) $roleId, \Spatie\Permission\Models\Role::class));
                    }
                }
            });
    }

    private function linkedDocumentIds(Customer $customer): Builder
    {
        $dossierClass = '\\Modules\\Transit\\Entities\\TransitDossier';

        return DocumentLink::query()
            ->select('document_id')
            ->where(function (Builder $query) use ($customer, $dossierClass) {
                $query->where(function (Builder $direct) use ($customer) {
                    $direct->where('linkable_type', Customer::class)
                        ->where('linkable_id', $customer->id);
                });

                $query->orWhere(function (Builder $sale) use ($customer) {
                    $sale->where('linkable_type', Sale::class)
                        ->whereIn('linkable_id', Sale::query()
                            ->where('customer_id', $customer->id)
                            ->select('id'));
                });

                if (class_exists($dossierClass)) {
                    $query->orWhere(function (Builder $dossier) use ($customer, $dossierClass) {
                        $dossier->where('linkable_type', $dossierClass)
                            ->whereIn('linkable_id', $dossierClass::query()
                                ->where('customer_id', $customer->id)
                                ->select('id'));
                    });
                }
            });
    }

    private function shareExists($sub, int $shareableId, string $shareableType): void
    {
        $sub->select(DB::raw('1'))
            ->from('dms_document_shares')
            ->whereColumn('dms_document_shares.document_id', 'dms_documents.id')
            ->where('dms_document_shares.can_view', true)
            ->where('dms_document_shares.shareable_type', $shareableType)
            ->where('dms_document_shares.shareable_id', $shareableId)
            ->where(function ($expiry) {
                $expiry->whereNull('dms_document_shares.expires_at')
                    ->orWhere('dms_document_shares.expires_at', '>', now());
            });
    }
}
