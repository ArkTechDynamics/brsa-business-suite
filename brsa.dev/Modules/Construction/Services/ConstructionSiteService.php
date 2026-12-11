<?php

namespace Modules\Construction\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Enums\SiteStatus;
use Modules\Project\Entities\Project;
use Modules\Project\Entities\ProjectCategory;

class ConstructionSiteService
{
    public function __construct(private ConstructionSequenceService $sequences)
    {
    }

    public function create(array $data): ConstructionSite
    {
        return DB::transaction(function () use ($data) {
            $data['code'] = $data['code'] ?? $this->sequences->nextSiteCode();

            if (empty($data['project_id'])) {
                $data['project_id'] = $this->createLinkedProject($data)->id;
            }

            $data['created_by'] = auth()->id();

            return ConstructionSite::create($data);
        });
    }

    public function update(ConstructionSite $site, array $data): ConstructionSite
    {
        // Le projet lié n'est jamais détaché implicitement depuis le formulaire.
        if (array_key_exists('project_id', $data) && empty($data['project_id'])) {
            unset($data['project_id']);
        }

        $site->update($data);

        return $site;
    }

    public function delete(ConstructionSite $site): void
    {
        if ($site->statements()->exists()) {
            throw ValidationException::withMessages([
                'site' => __('Ce chantier possède des situations de travaux et ne peut pas être supprimé.'),
            ]);
        }

        $site->delete();
    }

    /**
     * Transition de statut contrôlée (workflow § 3.4 et règles R-BTP-07/08).
     */
    public function transition(ConstructionSite $site, SiteStatus $target, ?string $reason = null): ConstructionSite
    {
        $current = $site->status instanceof SiteStatus
            ? $site->status
            : SiteStatus::from((string) $site->getRawOriginal('status'));

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => __('Transition non autorisée de « :from » vers « :to ».', [
                    'from' => $current->label(),
                    'to' => $target->label(),
                ]),
            ]);
        }

        if ($target === SiteStatus::Cancelled && blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => __('Un motif est obligatoire pour annuler un chantier.'),
            ]);
        }

        if ($target === SiteStatus::FinalAccepted && $site->hasBlockingReserves()) {
            throw ValidationException::withMessages([
                'status' => __('Des réserves bloquantes sont ouvertes : la réception définitive est impossible (R-BTP-08).'),
            ]);
        }

        if ($target === SiteStatus::Closed) {
            if ($site->statements()->whereIn('status', ['invoiced'])->exists()) {
                throw ValidationException::withMessages([
                    'status' => __('Des situations facturées ne sont pas encore payées : clôture impossible (R-BTP-07).'),
                ]);
            }
            if ($site->hasBlockingReserves()) {
                throw ValidationException::withMessages([
                    'status' => __('Des réserves bloquantes sont ouvertes : clôture impossible (R-BTP-07).'),
                ]);
            }
        }

        $update = ['status' => $target->value];

        if ($target === SiteStatus::Completed) {
            $update['actual_end_date'] = $site->actual_end_date ?: now()->toDateString();
        }

        if ($target === SiteStatus::Cancelled && $reason) {
            $update['notes'] = trim(((string) $site->notes) . "\n" . '[Annulation] ' . $reason);
        }

        $site->update($update);

        return $site;
    }

    /**
     * Un chantier est adossé à un projet existant : si aucun projet n'est
     * sélectionné, on crée le projet SalePro correspondant (catégorie BTP).
     */
    private function createLinkedProject(array $data): Project
    {
        $category = ProjectCategory::firstOrCreate(
            ['name' => 'BTP / Chantier'],
            ['is_active' => 1]
        );

        return Project::create([
            'title' => trim($data['code'] . ' - ' . $data['name']),
            'customer_id' => $data['customer_id'] ?? null,
            'project_category_id' => $category->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['planned_end_date'],
            'project_priority' => 'medium',
            'description' => $data['notes'] ?? null,
            'project_status' => 'not started',
            'added_by' => auth()->id(),
        ]);
    }
}
