<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\RealEstate\Entities\Commission;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\LeaseSchedule;
use Modules\RealEstate\Entities\MaintenanceRequest;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\RentPayment;
use Modules\RealEstate\Entities\Unit;

class DashboardController extends Controller
{
    public function index()
    {
        $unitsTotal = Unit::count();
        $unitsRented = Unit::where('status', 'rented')->count();
        $occupationRate = $unitsTotal > 0 ? round($unitsRented / $unitsTotal * 100, 1) : 0;

        $monthInvoices = RentInvoice::whereBetween('invoice_date', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->where('status', '!=', 'cancelled');

        $issuedAmount = (float) (clone $monthInvoices)->sum('total_amount');
        $collectedAmount = (float) (clone $monthInvoices)->sum('paid_amount');
        $collectionRate = $issuedAmount > 0 ? round($collectedAmount / $issuedAmount * 100, 1) : 0;

        $receivables = RentInvoice::whereIn('status', ['posted', 'partially_paid'])->get()
            ->sum(fn (RentInvoice $invoice) => $invoice->balance());

        $renewalsDue = Lease::where(function ($query) {
            $query->where('status', 'renewal_due')
                ->orWhere(fn ($sub) => $sub->where('status', 'active')
                    ->whereDate('end_date', '<=', now()->addDays(90)->toDateString()));
        })->count();

        $activeMandates = Mandate::where('status', 'active')->count();

        $commissionsMonth = (float) Commission::whereBetween('earned_at', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->sum('total_amount');

        $openMaintenance = MaintenanceRequest::whereIn('status', ['reported', 'approved', 'in_progress'])->count();

        $upcomingSchedules = LeaseSchedule::with(['lease.unit', 'lease.tenant'])
            ->whereIn('status', ['pending', 'late'])
            ->whereDate('due_date', '>=', today()->toDateString())
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $recentPayments = RentPayment::with(['invoice.lease.tenant'])
            ->latest('payment_date')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('realestate::backend.dashboard.index', compact(
            'unitsTotal', 'unitsRented', 'occupationRate', 'issuedAmount', 'collectedAmount',
            'collectionRate', 'receivables', 'renewalsDue', 'activeMandates', 'commissionsMonth',
            'openMaintenance', 'upcomingSchedules', 'recentPayments'
        ));
    }
}
