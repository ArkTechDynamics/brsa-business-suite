<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Portal\Http\Requests\UpdateProfileRequest;
use Modules\Portal\Services\PortalContext;

class ProfileController extends Controller
{
    public function edit(PortalContext $context)
    {
        return view('portal::portal.profile.edit', [
            'customer' => $context->customerOrFail(),
        ]);
    }

    public function update(UpdateProfileRequest $request, PortalContext $context)
    {
        $customer = $context->customerOrFail();
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($customer, $user, $data) {
            // Mise à jour volontairement limitée : nom, e-mail, téléphone.
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone_number'] ?? $user->phone,
            ])->save();

            $customer->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone_number' => $data['phone_number'] ?? $customer->phone_number,
            ])->save();
        });

        return back()->with('message', __('Votre profil a été mis à jour.'));
    }
}
