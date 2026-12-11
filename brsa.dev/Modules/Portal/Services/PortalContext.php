<?php

namespace Modules\Portal\Services;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Contexte du client connecté au portail.
 *
 * L'identité est TOUJOURS résolue depuis l'utilisateur authentifié et la
 * colonne customers.user_id. Aucun identifiant client venant de la requête
 * n'est accepté.
 */
class PortalContext
{
    private Customer|false|null $customer = null;

    public function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public function customer(): ?Customer
    {
        if ($this->customer !== null) {
            return $this->customer ?: null;
        }

        $user = $this->user();
        $this->customer = $user
            ? Customer::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->first() ?? false
            : false;

        return $this->customer ?: null;
    }

    public function customerOrFail(): Customer
    {
        $customer = $this->customer();
        abort_unless($customer, 403, __('Le portail client est réservé aux comptes clients actifs.'));

        return $customer;
    }

    public function id(): int
    {
        return (int) $this->customerOrFail()->id;
    }

    /**
     * Facture du client connecté uniquement (404 sinon, sans fuite d'information).
     */
    public function sale(int $saleId): Sale
    {
        return Sale::query()
            ->where('customer_id', $this->id())
            ->whereNull('voided_at')
            ->findOrFail($saleId);
    }

    /**
     * Dossier de transit du client connecté uniquement.
     */
    public function transitDossier(int $dossierId): mixed
    {
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        abort_unless(class_exists($class), 404);
        $dossier = $class::query()->where('customer_id', $this->id())->findOrFail($dossierId);

        return $dossier;
    }

    /**
     * Ticket du client connecté uniquement.
     */
    public function ticket(int $ticketId): mixed
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';
        abort_unless(class_exists($class), 404);

        return $class::query()->where('customer_id', $this->id())->findOrFail($ticketId);
    }
}
