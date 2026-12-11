<?php

namespace Tests\Feature\BrsaModules\Crm;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Services\CrmPipelineService;
use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class PipelineRulesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    private CrmPipelineService $service;
    private User $admin;
    private User $agent;
    private Pipeline $pipeline;
    private Stage $openStage;
    private Stage $wonStage;
    private Stage $lostStage;
    private Stage $foreignStage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
        $this->service = app(CrmPipelineService::class);

        // Rôle 1 = administrateur (CrmAccess::isAdmin).
        $adminRole = $this->createRole('QA Admin CRM', true, [], 1);
        $this->admin = $this->createUser($adminRole);
        $this->agent = $this->userWithPermissions([
            'module.crm.access',
            'crm-opportunity-view',
            'crm-opportunity-edit',
        ]);

        $this->pipeline = Pipeline::create([
            'name' => 'Pipeline QA',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->openStage = Stage::create([
            'pipeline_id' => $this->pipeline->id,
            'name' => 'Qualification QA',
            'probability' => 20,
            'type' => 'open',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->wonStage = Stage::create([
            'pipeline_id' => $this->pipeline->id,
            'name' => 'Gagnée QA',
            'probability' => 100,
            'type' => 'won',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $this->lostStage = Stage::create([
            'pipeline_id' => $this->pipeline->id,
            'name' => 'Perdue QA',
            'probability' => 0,
            'type' => 'lost',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $otherPipeline = Pipeline::create(['name' => 'Autre pipeline QA', 'is_active' => true]);
        $this->foreignStage = Stage::create([
            'pipeline_id' => $otherPipeline->id,
            'name' => 'Étape étrangère QA',
            'probability' => 10,
            'type' => 'open',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_a_stage_from_another_pipeline_is_rejected(): void
    {
        $opportunity = $this->opportunity();

        $this->expectException(ValidationException::class);

        $this->service->validateTransition($opportunity, $this->foreignStage, null, $this->admin);
    }

    public function test_a_lost_stage_requires_a_lost_reason(): void
    {
        $opportunity = $this->opportunity();

        try {
            $this->service->validateTransition($opportunity, $this->lostStage, null, $this->admin);
            $this->fail('Un motif de perte aurait dû être exigé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lost_reason_id', $exception->errors());
        }
    }

    public function test_a_won_stage_requires_a_customer(): void
    {
        $opportunity = $this->opportunity();

        $this->expectException(ValidationException::class);

        $this->service->validateTransition($opportunity, $this->wonStage, null, $this->admin);
    }

    public function test_a_won_stage_accepts_an_opportunity_with_a_customer(): void
    {
        $opportunity = $this->opportunity(['customer_id' => 123]);

        $this->service->validateTransition($opportunity, $this->wonStage, null, $this->admin);

        $this->addToAssertionCount(1);
    }

    public function test_a_won_stage_requires_a_document_when_configured(): void
    {
        config(['crm.rules.won_requires_document' => true]);
        $opportunity = $this->opportunity(['customer_id' => 123]);

        $this->expectException(ValidationException::class);

        $this->service->validateTransition($opportunity, $this->wonStage, null, $this->admin);
    }

    public function test_apply_stage_updates_the_opportunity_and_records_history(): void
    {
        $opportunity = $this->opportunity(['customer_id' => 123]);

        $history = $this->service->applyStage($opportunity, $this->wonStage, null, $this->admin);

        $opportunity->refresh();
        $this->assertSame($this->wonStage->id, (int) $opportunity->stage_id);
        $this->assertSame('won', $opportunity->status);
        $this->assertSame(100, (int) $opportunity->probability);
        $this->assertNotNull($opportunity->won_at);
        $this->assertNull($opportunity->lost_at);
        $this->assertSame($this->openStage->id, (int) $history->from_stage_id);
        $this->assertSame($this->wonStage->id, (int) $history->to_stage_id);
        $this->assertSame((int) $this->admin->id, (int) $history->changed_by);
    }

    public function test_lost_stage_records_reason_and_timestamp(): void
    {
        $reasonId = \Illuminate\Support\Facades\DB::table('crm_lost_reasons')->insertGetId([
            'name' => 'Motif QA',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $opportunity = $this->opportunity();

        $this->service->applyStage($opportunity, $this->lostStage, $reasonId, $this->admin);

        $opportunity->refresh();
        $this->assertSame('lost', $opportunity->status);
        $this->assertSame($reasonId, (int) $opportunity->lost_reason_id);
        $this->assertNotNull($opportunity->lost_at);
    }

    public function test_reopening_a_won_opportunity_requires_an_admin(): void
    {
        $opportunity = $this->opportunity(['customer_id' => 123]);
        $this->service->applyStage($opportunity, $this->wonStage, null, $this->admin);
        $opportunity->refresh();

        try {
            $this->service->applyStage($opportunity, $this->openStage, null, $this->agent);
            $this->fail('La réouverture aurait dû être refusée à un non-administrateur.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('stage_id', $exception->errors());
        }

        $this->service->applyStage($opportunity, $this->openStage, null, $this->admin);

        $opportunity->refresh();
        $this->assertSame('open', $opportunity->status);
        $this->assertNull($opportunity->won_at);
    }

    private function opportunity(array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'code' => 'QA-OPP-' . uniqid(),
            'name' => 'Opportunité QA',
            'pipeline_id' => $this->pipeline->id,
            'stage_id' => $this->openStage->id,
            'owner_id' => $this->admin->id,
            'amount' => 100000,
            'exchange_rate' => 1,
            'amount_xof' => 100000,
            'probability' => 20,
            'status' => 'open',
            'stage_changed_at' => now(),
            'created_by' => $this->admin->id,
        ], $overrides));
    }
}
