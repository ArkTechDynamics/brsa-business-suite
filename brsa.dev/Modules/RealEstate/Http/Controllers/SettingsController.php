<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\RealEstate\Services\SettingsService;

class SettingsController extends Controller
{
    public function index(SettingsService $settings)
    {
        return view('realestate::backend.settings.index', [
            'managementFeeRate' => $settings->managementFeeRate() * 100,
            'commissionRate' => $settings->commissionRate() * 100,
            'vatRate' => $settings->vatRate() * 100,
            'rentGraceDays' => $settings->rentGraceDays(),
            'references' => config('realestate.references', []),
        ]);
    }

    public function update(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'management_fee_rate' => 'required|numeric|min:0|max:100',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'vat_rate' => 'required|numeric|min:0|max:100',
            'rent_grace_days' => 'required|integer|min:0|max:60',
        ]);

        $settings->set('management_fee_rate', round((float) $data['management_fee_rate'] / 100, 4));
        $settings->set('commission_rate', round((float) $data['commission_rate'] / 100, 4));
        $settings->set('vat_rate', round((float) $data['vat_rate'] / 100, 4));
        $settings->set('rent_grace_days', (int) $data['rent_grace_days']);

        return back()->with('message', 'Paramètres du module enregistrés.');
    }
}
