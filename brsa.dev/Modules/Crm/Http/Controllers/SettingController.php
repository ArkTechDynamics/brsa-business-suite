<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Entities\LostReason;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Entities\Source;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Entities\StageHistory;
use Modules\Crm\Enums\StageType;

class SettingController extends Controller
{
    public function index()
    {
        $pipelines = Pipeline::with(['stages' => fn ($query) => $query->orderBy('sort_order')])
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->get();
        $sources = Source::orderBy('name')->get();
        $lostReasons = LostReason::orderBy('name')->get();
        $stageTypes = StageType::options();

        return view('crm::backend.settings.index', compact('pipelines', 'sources', 'lostReasons', 'stageTypes'));
    }

    public function storePipeline(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($request, $data) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                Pipeline::query()->update(['is_default' => false]);
            }

            Pipeline::create([
                'name' => $data['name'],
                'is_default' => $isDefault,
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);
        });

        return back()->with('message', 'Pipeline créé.');
    }

    public function updatePipeline(Request $request, Pipeline $pipeline)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($request, $data, $pipeline) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                Pipeline::whereKeyNot($pipeline->id)->update(['is_default' => false]);
            }

            $pipeline->update([
                'name' => $data['name'],
                'is_default' => $isDefault,
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);
        });

        return back()->with('message', 'Pipeline mis à jour.');
    }

    public function storeStage(Request $request)
    {
        $data = $request->validate([
            'pipeline_id' => 'required|exists:crm_pipelines,id',
            'name' => 'required|string|max:120',
            'probability' => 'required|integer|min:0|max:100',
            'type' => 'required|in:open,won,lost',
            'color' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
            'rotting_days' => 'nullable|integer|min:0|max:365',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        Stage::create($data);

        return back()->with('message', 'Étape ajoutée au pipeline.');
    }

    public function updateStage(Request $request, Stage $stage)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'probability' => 'required|integer|min:0|max:100',
            'type' => 'required|in:open,won,lost',
            'color' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
            'rotting_days' => 'nullable|integer|min:0|max:365',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $stage->update($data);

        return back()->with('message', 'Étape mise à jour.');
    }

    public function destroyStage(Stage $stage)
    {
        $hasOpportunities = $stage->opportunities()->exists();
        $hasHistories = StageHistory::where('to_stage_id', $stage->id)->exists();

        if ($hasOpportunities || $hasHistories) {
            return back()->with(
                'not_permitted',
                'Cette étape est utilisée par des opportunités ou un historique : désactivez-la au lieu de la supprimer.'
            );
        }

        $stage->delete();

        return back()->with('message', 'Étape supprimée.');
    }

    public function storeSource(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        Source::create([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('message', 'Source ajoutée.');
    }

    public function updateSource(Request $request, Source $source)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        $source->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('message', 'Source mise à jour.');
    }

    public function storeLostReason(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        LostReason::create([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('message', 'Motif de perte ajouté.');
    }

    public function updateLostReason(Request $request, LostReason $lostReason)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        $lostReason->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('message', 'Motif de perte mis à jour.');
    }
}
