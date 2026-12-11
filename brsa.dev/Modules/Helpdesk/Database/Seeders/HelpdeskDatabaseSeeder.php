<?php

namespace Modules\Helpdesk\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Helpdesk\Entities\KbCategory;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\TicketCategory;

class HelpdeskDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $standard = SlaPolicy::updateOrCreate(
            ['name' => 'Standard'],
            [
                'description' => __('Politique SLA par défaut : incident courant en horaires ouvrés.'),
                'first_response_minutes' => 240,
                'resolution_minutes' => 2880,
                'business_hours' => [
                    'timezone' => 'Africa/Dakar',
                    'days' => [1, 2, 3, 4, 5],
                    'start' => '08:00',
                    'end' => '18:00',
                ],
                'is_active' => true,
            ]
        );

        SlaPolicy::updateOrCreate(
            ['name' => 'Critique'],
            [
                'description' => __('Incident bloquant : réponse et résolution accélérées.'),
                'first_response_minutes' => 60,
                'resolution_minutes' => 480,
                'business_hours' => [
                    'timezone' => 'Africa/Dakar',
                    'days' => [1, 2, 3, 4, 5, 6],
                    'start' => '08:00',
                    'end' => '20:00',
                ],
                'is_active' => true,
            ]
        );

        if (!SlaPolicy::where('is_default', true)->exists()) {
            $standard->update(['is_default' => true]);
        }

        $categories = [
            ['name' => 'Incident technique', 'slug' => 'incident-technique', 'sla_policy_id' => $standard->id, 'sort_order' => 1],
            ['name' => 'Facturation', 'slug' => 'facturation', 'sla_policy_id' => $standard->id, 'sort_order' => 2],
            ['name' => 'Livraison', 'slug' => 'livraison', 'sla_policy_id' => $standard->id, 'sort_order' => 3],
            ['name' => 'Demande commerciale', 'slug' => 'demande-commerciale', 'sla_policy_id' => $standard->id, 'sort_order' => 4],
            ['name' => 'Autre', 'slug' => 'autre', 'sla_policy_id' => null, 'sort_order' => 99],
        ];

        foreach ($categories as $category) {
            TicketCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category + ['is_active' => true]
            );
        }

        KbCategory::updateOrCreate(
            ['slug' => 'faq'],
            ['name' => 'FAQ', 'is_active' => true, 'sort_order' => 1]
        );
    }
}
