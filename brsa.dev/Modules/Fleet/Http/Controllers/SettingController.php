<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Fleet\Entities\FleetSetting;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'alert_document_days' => FleetSetting::get('alert_document_days', config('fleet.alerts.document_days')),
            'alert_incident_days' => FleetSetting::get('alert_incident_days', config('fleet.alerts.incident_open_days')),
            'consumption_alert_threshold' => FleetSetting::get('consumption_alert_threshold', config('fleet.alerts.consumption_threshold_percent')),
            'maintenance_next_km' => FleetSetting::get('maintenance_next_km', config('fleet.maintenance.next_odometer_km')),
            'maintenance_next_days' => FleetSetting::get('maintenance_next_days', config('fleet.maintenance.next_date_days')),
            'default_fuel_price' => FleetSetting::get('default_fuel_price'),
        ];

        return view('fleet::backend.settings.index', [
            'settings' => $settings,
            'config' => config('fleet'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'alert_document_days' => ['required', 'string', 'max:100', 'regex:/^\d+(\s*,\s*\d+)*$/'],
            'alert_incident_days' => ['required', 'integer', 'min:1', 'max:365'],
            'consumption_alert_threshold' => ['required', 'integer', 'min:5', 'max:100'],
            'maintenance_next_km' => ['required', 'integer', 'min:1000', 'max:100000'],
            'maintenance_next_days' => ['required', 'integer', 'min:30', 'max:730'],
            'default_fuel_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($data as $key => $value) {
            FleetSetting::set($key, $value);
        }

        return back()->with('message', __('Paramètres flotte enregistrés.'));
    }
}
