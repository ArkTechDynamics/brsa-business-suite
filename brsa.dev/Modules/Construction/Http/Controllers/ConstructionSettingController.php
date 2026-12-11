<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;

class ConstructionSettingController extends Controller
{
    public function index()
    {
        $settings = [
            'Taux de TVA par défaut' => config('construction.vat_rate_default') . ' %',
            'Taux de retenue de garantie par défaut' => config('construction.retention_rate_default') . ' %',
            'Taux d\'avance par défaut' => config('construction.advance_rate_default') . ' %',
            'Tolérance de dépassement du contrat' => config('construction.contract_tolerance_percent') . ' %',
            'Alertes de paiement (jours)' => implode(' / ', (array) config('construction.payment_alert_days')),
        ];

        $siteTypes = config('construction.site_types');
        $contractTypes = config('construction.contract_types');
        $units = config('construction.units');

        return view('construction::backend.settings.index', compact('settings', 'siteTypes', 'contractTypes', 'units'));
    }
}
