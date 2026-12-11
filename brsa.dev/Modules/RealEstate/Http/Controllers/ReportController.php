<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\RealEstate\Entities\MaintenanceRequest;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\Unit;

class ReportController extends Controller
{
    public function index()
    {
        return view('realestate::backend.reports.index');
    }

    public function profitability()
    {
        $properties = Property::with('units')->orderBy('name')->get()->map(function (Property $property) {
            $unitIds = $property->units->pluck('id');

            $collected = (float) RentInvoice::whereHas('lease', fn ($query) => $query->whereIn('unit_id', $unitIds))
                ->whereIn('status', ['paid', 'partially_paid'])
                ->sum('paid_amount');

            $charges = (float) MaintenanceRequest::whereIn('unit_id', $unitIds)
                ->where('status', 'completed')
                ->sum('actual_cost');

            $net = $collected - $charges;
            $value = (float) $property->sale_price;

            return [
                'property' => $property,
                'units' => $unitIds->count(),
                'collected' => $collected,
                'charges' => $charges,
                'net' => $net,
                'value' => $value,
                'yield' => $value > 0 ? round($net / $value * 100, 2) : null,
            ];
        });

        return view('realestate::backend.reports.profitability', compact('properties'));
    }

    public function receivables()
    {
        $invoices = RentInvoice::with(['lease.unit.property', 'lease.tenant'])
            ->whereIn('status', ['posted', 'partially_paid'])
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->orderBy('due_date')
            ->paginate(30);

        $aging = [
            'current' => 0.0,
            '1_30' => 0.0,
            '31_60' => 0.0,
            '61_90' => 0.0,
            'over_90' => 0.0,
        ];

        foreach (RentInvoice::whereIn('status', ['posted', 'partially_paid'])->get() as $invoice) {
            $days = $invoice->due_date ? max(0, (int) $invoice->due_date->diffInDays(today(), false)) : 0;
            $balance = $invoice->balance();

            if ($days <= 0) {
                $aging['current'] += $balance;
            } elseif ($days <= 30) {
                $aging['1_30'] += $balance;
            } elseif ($days <= 60) {
                $aging['31_60'] += $balance;
            } elseif ($days <= 90) {
                $aging['61_90'] += $balance;
            } else {
                $aging['over_90'] += $balance;
            }
        }

        $totalReceivable = array_sum($aging);

        return view('realestate::backend.reports.receivables', compact('invoices', 'aging', 'totalReceivable'));
    }
}
