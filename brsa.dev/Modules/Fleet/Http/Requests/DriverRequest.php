<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Fleet\Enums\DriverStatus;

class DriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $driver = $this->route('driver');

        return [
            'code' => ['nullable', 'string', 'max:40', Rule::unique('fleet_drivers', 'code')->ignore($driver?->id)],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'license_no' => ['required', 'string', 'max:40'],
            'license_category' => ['nullable', 'string', 'max:10'],
            'license_expires_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_column(DriverStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('nom'),
            'license_no' => __('numéro de permis'),
            'license_expires_at' => __('expiration du permis'),
        ];
    }
}
