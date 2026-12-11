<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\LostReason;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Services\CrmPipelineService;

class PipelineController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $pipelines = Pipeline::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->get();

        $pipeline = $request->filled('pipeline')
            ? $pipelines->firstWhere('id', (int) $request->input('pipeline'))
            : $pipelines->first();
        $pipeline = $pipeline ?: $pipelines->first();

        $stages = $pipeline
            ? $pipeline->stages()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $query = Opportunity::visibleTo($user)
            ->with(['owner', 'customer', 'lead'])
            ->where('status', 'open');

        if ($pipeline) {
            $query->where('pipeline_id', $pipeline->id);
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->input('owner_id'));
        }

        $opportunities = $query->orderByDesc('amount_xof')->get()->groupBy('stage_id');

        $owners = User::where('is_active', 1)->where('is_deleted', 0)
            ->orderBy('name')->get(['id', 'name']);

        $lostReasons = LostReason::where('is_active', true)->orderBy('name')->get();

        return view('crm::backend.pipeline.index', compact(
            'pipelines', 'pipeline', 'stages', 'opportunities', 'owners', 'lostReasons'
        ));
    }

    public function move(Request $request, Opportunity $opportunity, CrmPipelineService $pipelineService)
    {
        abort_unless($opportunity->isVisibleTo(auth()->user()), 403);

        try {
            $data = $request->validate([
                'stage_id' => 'required|integer|exists:crm_stages,id',
                'lost_reason_id' => 'nullable|integer|exists:crm_lost_reasons,id',
                'notes' => 'nullable|string|max:500',
            ]);

            $stage = Stage::findOrFail($data['stage_id']);

            $pipelineService->applyStage(
                $opportunity,
                $stage,
                isset($data['lost_reason_id']) ? (int) $data['lost_reason_id'] : null,
                auth()->user(),
                $data['notes'] ?? null
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => collect($exception->errors())->flatten()->first(),
                    'errors' => $exception->errors(),
                ], 422);
            }

            return back()->withErrors($exception->errors())->withInput();
        }

        $message = 'Opportunité déplacée vers « ' . $stage->name . ' ».';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('message', $message);
    }
}
