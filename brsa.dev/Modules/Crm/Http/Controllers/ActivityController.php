<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Crm\Entities\Activity;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Enums\ActivityStatus;
use Modules\Crm\Enums\ActivityType;
use Modules\Crm\Support\CrmAccess;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Activity::visibleTo($user)->with(['user', 'activityable'])->orderBy('due_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } elseif ($request->input('scope') !== 'all') {
            $query->whereIn('status', ['planned']);
        }
        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->input('activity_type'));
        }
        if ($request->input('scope') === 'overdue') {
            $query->where('status', 'planned')->where('due_at', '<', now());
        }
        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($sub) use ($term) {
                $sub->where('subject', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $activities = $query->paginate(config('crm.pagination', 20))->withQueryString();

        $counts = [
            'planned' => Activity::visibleTo($user)->where('status', 'planned')->count(),
            'overdue' => Activity::visibleTo($user)->where('status', 'planned')->where('due_at', '<', now())->count(),
            'completed' => Activity::visibleTo($user)->where('status', 'completed')->count(),
        ];

        $leads = Lead::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']);
        $opportunities = Opportunity::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']);
        $users = CrmAccess::seesAll($user)
            ? User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name'])
            : collect();
        $types = ActivityType::options();
        $statuses = ActivityStatus::options();

        return view('crm::backend.activities.index', compact(
            'activities', 'counts', 'leads', 'opportunities', 'users', 'types', 'statuses'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'activity_type' => 'required|in:call,meeting,email,whatsapp,visit,demo,task',
            'subject' => 'required|string|max:191',
            'description' => 'nullable|string',
            'entity' => 'nullable|string|max:40',
            'activityable_type' => 'nullable|in:lead,opportunity,customer',
            'activityable_id' => 'nullable|integer|min:1',
            'due_at' => 'required|date',
            'remind_at' => 'nullable|date',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'user_id' => 'nullable|exists:users,id',
        ]);

        [$type, $id] = $this->resolveTarget($request);

        $userId = CrmAccess::seesAll(auth()->user()) && !empty($data['user_id'])
            ? (int) $data['user_id']
            : auth()->id();

        $activity = Activity::create([
            'activity_type' => $data['activity_type'],
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'activityable_type' => $type,
            'activityable_id' => $id,
            'due_at' => $data['due_at'],
            'remind_at' => $data['remind_at'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'status' => ActivityStatus::Planned->value,
            'user_id' => $userId,
            'created_by' => auth()->id(),
        ]);

        $this->syncNextActivity($type, $id);

        return back()->with('message', 'Activité « ' . $activity->subject . ' » planifiée.');
    }

    public function update(Request $request, Activity $activity)
    {
        abort_unless($activity->isVisibleTo(auth()->user()), 403);

        $data = $request->validate([
            'subject' => 'nullable|string|max:191',
            'due_at' => 'nullable|date',
            'description' => 'nullable|string',
            'status' => 'required|in:planned,cancelled',
        ]);

        $activity->update(array_filter($data, fn ($value) => $value !== null));

        $this->syncNextActivity($activity->activityable_type, (int) $activity->activityable_id);

        return back()->with('message', 'Activité mise à jour.');
    }

    public function complete(Request $request, Activity $activity)
    {
        abort_unless($activity->isVisibleTo(auth()->user()), 403);

        $data = $request->validate([
            'outcome' => 'required|string|max:2000',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
        ]);

        $activity->update([
            'status' => ActivityStatus::Completed->value,
            'completed_at' => now(),
            'outcome' => $data['outcome'],
            'duration_minutes' => $data['duration_minutes'] ?? $activity->duration_minutes,
        ]);

        if ($activity->activityable_type === 'lead') {
            $lead = Lead::find($activity->activityable_id);
            $lead?->update(['last_contacted_at' => now()]);
        }

        $this->syncNextActivity($activity->activityable_type, (int) $activity->activityable_id);

        return back()->with('message', 'Activité terminée.');
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolveTarget(Request $request): array
    {
        $type = $request->input('activityable_type');
        $id = (int) $request->input('activityable_id');

        $entity = trim((string) $request->input('entity'));
        if ($entity !== '' && str_contains($entity, ':')) {
            [$type, $id] = explode(':', $entity, 2);
            $id = (int) $id;
        }

        if (!in_array($type, ['lead', 'opportunity', 'customer'], true) || $id < 1) {
            throw ValidationException::withMessages([
                'entity' => 'Sélectionnez la fiche à laquelle rattacher l\'activité.',
            ]);
        }

        if ($type === 'lead') {
            $lead = Lead::findOrFail($id);
            abort_unless($lead->isVisibleTo(auth()->user()), 403);
        } elseif ($type === 'opportunity') {
            $opportunity = Opportunity::findOrFail($id);
            abort_unless($opportunity->isVisibleTo(auth()->user()), 403);
        } else {
            Customer::findOrFail($id);
        }

        return [$type, $id];
    }

    private function syncNextActivity(string $type, int $id): void
    {
        $next = Activity::query()
            ->where('activityable_type', $type)
            ->where('activityable_id', $id)
            ->where('status', 'planned')
            ->orderBy('due_at')
            ->value('due_at');

        if ($type === 'lead') {
            Lead::whereKey($id)->update(['next_activity_at' => $next]);
        } elseif ($type === 'opportunity') {
            Opportunity::whereKey($id)->update(['next_activity_at' => $next]);
        }
    }
}
