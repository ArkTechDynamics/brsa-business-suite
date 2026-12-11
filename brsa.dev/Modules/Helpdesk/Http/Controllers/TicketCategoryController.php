<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\TicketCategory;
use Modules\Helpdesk\Http\Requests\StoreTicketCategoryRequest;

class TicketCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = TicketCategory::with(['parent', 'slaPolicy'])
            ->withCount('tickets')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $editing = $request->filled('edit')
            ? TicketCategory::find($request->integer('edit'))
            : null;

        $policies = SlaPolicy::orderBy('name')->get(['id', 'name']);
        $parents = TicketCategory::orderBy('name')->get(['id', 'name']);

        return view('helpdesk::backend.categories.index', compact('categories', 'editing', 'policies', 'parents'));
    }

    public function store(StoreTicketCategoryRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        TicketCategory::create($data);

        return redirect()->route('helpdesk.categories.index')
            ->with('message', __('Catégorie créée.'));
    }

    public function update(StoreTicketCategoryRequest $request, TicketCategory $category)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $category->update($data);

        return redirect()->route('helpdesk.categories.index')
            ->with('message', __('Catégorie mise à jour.'));
    }
}
