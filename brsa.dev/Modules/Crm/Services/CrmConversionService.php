<?php

namespace Modules\Crm\Services;

use App\Enums\CustomerTypeEnum;
use App\Models\Biller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Activity;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Enums\LeadStatus;

class CrmConversionService
{
    public function __construct(
        private CrmReferenceService $references,
        private CrmPipelineService $pipeline,
        private InvoiceService $invoiceService
    ) {
    }

    /**
     * Convertit un prospect en client (rattachement si doublon) et,
     * éventuellement, crée une opportunité. Transactionnel et idempotent.
     *
     * @return array{customer: Customer, opportunity: ?Opportunity, already: bool}
     */
    public function convertLead(
        Lead $lead,
        bool $createOpportunity,
        ?string $opportunityName,
        float $amount,
        User $user
    ): array {
        return DB::transaction(function () use ($lead, $createOpportunity, $opportunityName, $amount, $user) {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if ($lead->isConverted() && $lead->customer_id) {
                return [
                    'customer' => Customer::find($lead->customer_id),
                    'opportunity' => null,
                    'already' => true,
                ];
            }

            $customer = $this->findMatchingCustomer($lead);

            if (!$customer) {
                $phone = trim((string) ($lead->phone ?: $lead->whatsapp));
                if ($phone === '') {
                    throw ValidationException::withMessages([
                        'phone' => 'Un téléphone ou un WhatsApp est requis pour créer le client.',
                    ]);
                }

                $customer = Customer::create([
                    'customer_group_id' => CustomerGroup::query()->orderBy('id')->value('id') ?? 1,
                    'name' => $lead->name,
                    'company_name' => $lead->company_name,
                    'email' => $lead->email,
                    'phone_number' => $phone,
                    'wa_number' => $lead->whatsapp,
                    'type' => CustomerTypeEnum::REGULAR->value,
                    'is_active' => true,
                ]);
            }

            $lead->update([
                'customer_id' => $customer->id,
                'status' => LeadStatus::Converted->value,
                'converted_at' => now(),
                'converted_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $opportunity = null;
            if ($createOpportunity) {
                $opportunity = $this->createOpportunityFromLead($lead, $customer, $opportunityName, $amount, $user);
            }

            Activity::create([
                'activity_type' => 'task',
                'subject' => 'Conversion du prospect',
                'description' => 'Prospect ' . $lead->code . ' converti en client '
                    . ($customer->company_name ?: $customer->name) . '.',
                'activityable_type' => 'lead',
                'activityable_id' => $lead->id,
                'due_at' => now(),
                'completed_at' => now(),
                'status' => 'completed',
                'outcome' => 'Client #' . $customer->id
                    . ($opportunity ? ' · Opportunité ' . $opportunity->code : ''),
                'user_id' => $user->id,
                'created_by' => $user->id,
            ]);

            return ['customer' => $customer, 'opportunity' => $opportunity, 'already' => false];
        });
    }

    /**
     * Crée un devis brouillon depuis une opportunité (idempotent).
     *
     * @return array{quotation: Quotation, created: bool}
     */
    public function createQuotation(Opportunity $opportunity, User $user): array
    {
        return DB::transaction(function () use ($opportunity, $user) {
            $opportunity = Opportunity::whereKey($opportunity->id)->lockForUpdate()->firstOrFail();

            if ($opportunity->quotation_id) {
                $existing = Quotation::find($opportunity->quotation_id);
                if ($existing) {
                    return ['quotation' => $existing, 'created' => false];
                }
            }

            if (!$opportunity->customer_id) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Associez un client à l\'opportunité avant de créer un devis.',
                ]);
            }

            $biller = Biller::query()->where('is_active', true)->orderBy('id')->first();
            $warehouse = Warehouse::query()->where('is_active', true)->orderBy('id')->first();

            if (!$biller || !$warehouse) {
                throw ValidationException::withMessages([
                    'quotation' => 'Un facturier (biller) et un entrepôt actifs sont requis pour créer un devis.',
                ]);
            }

            $amount = (float) $opportunity->amount;

            $quotation = Quotation::create([
                'reference_no' => $this->invoiceService->generateInvoiceName('qr-', false, true),
                'user_id' => $user->id,
                'biller_id' => $biller->id,
                'customer_id' => $opportunity->customer_id,
                'warehouse_id' => $warehouse->id,
                'item' => 0,
                'total_qty' => 0,
                'total_discount' => 0,
                'total_tax' => 0,
                'total_price' => $amount,
                'order_tax_rate' => 0,
                'order_tax' => 0,
                'order_discount' => 0,
                'shipping_cost' => 0,
                'grand_total' => $amount,
                'quotation_status' => 0,
                'note' => 'Issue de l\'opportunité ' . $opportunity->code . ' : ' . $opportunity->name,
            ]);

            $opportunity->update([
                'quotation_id' => $quotation->id,
                'updated_by' => $user->id,
            ]);

            return ['quotation' => $quotation, 'created' => true];
        });
    }

    private function findMatchingCustomer(Lead $lead): ?Customer
    {
        $email = trim((string) $lead->email);
        $phone = trim((string) ($lead->phone ?: $lead->whatsapp));

        if ($email === '' && $phone === '') {
            return null;
        }

        return Customer::query()
            ->where(function ($query) use ($email, $phone) {
                if ($email !== '') {
                    $query->orWhere('email', $email);
                }
                if ($phone !== '') {
                    $query->orWhere('phone_number', $phone)->orWhere('wa_number', $phone);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first();
    }

    private function createOpportunityFromLead(
        Lead $lead,
        Customer $customer,
        ?string $name,
        float $amount,
        User $user
    ): ?Opportunity {
        $pipeline = Pipeline::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first();

        if (!$pipeline) {
            return null;
        }

        $stage = $pipeline->stages()
            ->where('is_active', true)
            ->where('type', 'open')
            ->orderBy('sort_order')
            ->first()
            ?? $pipeline->stages()->where('is_active', true)->orderBy('sort_order')->first();

        if (!$stage) {
            return null;
        }

        $opportunity = Opportunity::create([
            'code' => $this->references->nextOpportunityCode(),
            'name' => $name ?: $lead->name,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
            'lead_id' => $lead->id,
            'customer_id' => $customer->id,
            'owner_id' => $lead->owner_id ?: $user->id,
            'amount' => $amount,
            'exchange_rate' => 1,
            'amount_xof' => $amount,
            'probability' => $stage->probability,
            'status' => $stage->type,
            'source_id' => $lead->source_id,
            'stage_changed_at' => now(),
            'created_by' => $user->id,
        ]);

        $this->pipeline->recordInitialStage(
            $opportunity,
            $stage,
            $user,
            'Création par conversion du prospect ' . $lead->code
        );

        return $opportunity;
    }
}
