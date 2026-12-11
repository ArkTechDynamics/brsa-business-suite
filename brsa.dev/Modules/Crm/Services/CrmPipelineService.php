<?php

namespace Modules\Crm\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Entities\StageHistory;
use Modules\Crm\Enums\OpportunityStatus;
use Modules\Crm\Enums\StageType;
use Modules\Crm\Support\CrmAccess;

class CrmPipelineService
{
    /**
     * Vérifie les règles CRM avant d'entrer dans une étape
     * (pipeline, réouverture, motif de perte, opportunité gagnée).
     */
    public function validateTransition(
        Opportunity $opportunity,
        Stage $stage,
        ?int $lostReasonId,
        User $user,
        bool $checkReopen = true
    ): void {
        if ((int) $stage->pipeline_id !== (int) $opportunity->pipeline_id) {
            throw ValidationException::withMessages([
                'stage_id' => 'Cette étape n\'appartient pas au pipeline de l\'opportunité.',
            ]);
        }

        $isReopen = $checkReopen
            && $opportunity->status !== OpportunityStatus::Open->value
            && $stage->type === StageType::Open->value;

        if ($isReopen && !CrmAccess::isAdmin($user)) {
            throw ValidationException::withMessages([
                'stage_id' => 'Seul un administrateur peut réactiver une opportunité gagnée ou perdue.',
            ]);
        }

        if ($stage->type === StageType::Lost->value && !$lostReasonId) {
            throw ValidationException::withMessages([
                'lost_reason_id' => 'Un motif est obligatoire pour marquer une opportunité perdue.',
            ]);
        }

        if ($stage->type === StageType::Won->value) {
            if (config('crm.rules.won_requires_customer', true) && !$opportunity->customer_id) {
                throw ValidationException::withMessages([
                    'stage_id' => 'Associez un client à l\'opportunité avant de la gagner.',
                ]);
            }
            if (config('crm.rules.won_requires_document', false)
                && !$opportunity->quotation_id && !$opportunity->sale_id) {
                throw ValidationException::withMessages([
                    'stage_id' => 'Un devis ou une vente est obligatoire pour gagner cette opportunité.',
                ]);
            }
        }
    }

    /**
     * Déplace une opportunité vers une étape en appliquant les règles CRM
     * (probabilité, statut, motif de perte, réouverture) et en historisant.
     */
    public function applyStage(
        Opportunity $opportunity,
        Stage $stage,
        ?int $lostReasonId,
        User $user,
        ?string $notes = null
    ): StageHistory {
        $this->validateTransition($opportunity, $stage, $lostReasonId, $user);

        return DB::transaction(function () use ($opportunity, $stage, $lostReasonId, $user, $notes) {
            $changedAt = now();
            $duration = $opportunity->stage_changed_at
                ? (int) round(abs($changedAt->diffInSeconds($opportunity->stage_changed_at)))
                : null;

            $history = StageHistory::create([
                'opportunity_id' => $opportunity->id,
                'from_stage_id' => $opportunity->stage_id,
                'to_stage_id' => $stage->id,
                'changed_by' => $user->id,
                'changed_at' => $changedAt,
                'duration_seconds' => $duration,
                'notes' => $notes,
            ]);

            $opportunity->update([
                'stage_id' => $stage->id,
                'probability' => (int) $stage->probability,
                'status' => $stage->type,
                'won_at' => $stage->type === StageType::Won->value ? $changedAt : null,
                'lost_at' => $stage->type === StageType::Lost->value ? $changedAt : null,
                'lost_reason_id' => $stage->type === StageType::Lost->value ? $lostReasonId : null,
                'stage_changed_at' => $changedAt,
                'updated_by' => $user->id,
            ]);

            return $history;
        });
    }

    public function recordInitialStage(Opportunity $opportunity, Stage $stage, User $user, ?string $notes = null): StageHistory
    {
        return StageHistory::create([
            'opportunity_id' => $opportunity->id,
            'from_stage_id' => null,
            'to_stage_id' => $stage->id,
            'changed_by' => $user->id,
            'changed_at' => now(),
            'duration_seconds' => null,
            'notes' => $notes,
        ]);
    }
}
