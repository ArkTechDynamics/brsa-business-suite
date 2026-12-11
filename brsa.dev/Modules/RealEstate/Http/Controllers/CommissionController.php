<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Commission;
use Modules\RealEstate\Enums\CommissionStatus;

class CommissionController extends Controller
{
    public function index(Request $request)
    {
        $commissions = Commission::with('mandate.owner')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('source_type'), fn ($query) => $query->where('source_type', $request->source_type))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('earned_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('earned_at', '<=', $request->to))
            ->latest('earned_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'amount' => (float) Commission::sum('amount'),
            'tax' => (float) Commission::sum('tax_amount'),
            'total' => (float) Commission::sum('total_amount'),
            'pending' => (float) Commission::where('status', 'pending')->sum('total_amount'),
        ];

        return view('realestate::backend.commissions.index', compact('commissions', 'totals'));
    }

    public function updateStatus(Request $request, Commission $commission)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,invoiced,paid',
            'invoice_id' => 'nullable|integer',
        ]);

        $commission->update([
            'status' => $data['status'],
            'invoice_id' => $data['invoice_id'] ?? $commission->invoice_id,
        ]);

        app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
            ->postCommission($commission->fresh());

        return back()->with('message', 'Statut de la commission mis à jour.');
    }
}
