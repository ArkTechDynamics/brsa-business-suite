<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('crm_pipelines')->count() === 0) {
            $now = now();

            $pipelineId = DB::table('crm_pipelines')->insertGetId([
                'name' => 'Pipeline commercial',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $stages = [
                ['name' => 'Qualification', 'probability' => 10, 'type' => 'open', 'color' => '#0d6efd', 'rotting_days' => 15],
                ['name' => 'Analyse des besoins', 'probability' => 25, 'type' => 'open', 'color' => '#6610f2', 'rotting_days' => 21],
                ['name' => 'Proposition', 'probability' => 50, 'type' => 'open', 'color' => '#fd7e14', 'rotting_days' => 21],
                ['name' => 'Négociation', 'probability' => 75, 'type' => 'open', 'color' => '#ffc107', 'rotting_days' => 30],
                ['name' => 'Gagnée', 'probability' => 100, 'type' => 'won', 'color' => '#198754', 'rotting_days' => null],
                ['name' => 'Perdue', 'probability' => 0, 'type' => 'lost', 'color' => '#dc3545', 'rotting_days' => null],
            ];

            foreach ($stages as $index => $stage) {
                DB::table('crm_stages')->insert($stage + [
                    'pipeline_id' => $pipelineId,
                    'sort_order' => $index,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('crm_sources')->count() === 0) {
            $now = now();
            foreach (['Recommandation', 'Salon', 'Site web', 'WhatsApp', 'Terrain', 'Appel d\'offres', 'Autre'] as $name) {
                DB::table('crm_sources')->insert([
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('crm_lost_reasons')->count() === 0) {
            $now = now();
            foreach (['Prix trop élevé', 'Concurrence', 'Pas de budget', 'Projet reporté', 'Pas de réponse', 'Autre'] as $name) {
                DB::table('crm_lost_reasons')->insert([
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Les données de paramétrage sont supprimées avec les tables.
    }
};
