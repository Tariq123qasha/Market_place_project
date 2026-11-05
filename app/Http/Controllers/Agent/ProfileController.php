<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $agent = auth()->user()->deliveryAgent;
        return view('agent.profile.edit', compact('agent'));
    }

    public function update(Request $request): RedirectResponse
    {
        $agent = auth()->user()->deliveryAgent;

        $data = $request->validate([
            'phone'           => ['sometimes', 'string', 'max:20'],
            'phone_alternate' => ['nullable', 'string', 'max:20'],
            'whatsapp'        => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'avatar'          => ['nullable', 'image', 'max:2048'],
            'emergency_contact' => ['nullable', 'array'],
            'emergency_contact.name'     => ['nullable', 'string', 'max:150'],
            'emergency_contact.relation' => ['nullable', 'string', 'max:50'],
            'emergency_contact.phone'    => ['nullable', 'string', 'max:20'],
            'bank_name'         => ['nullable', 'string', 'max:100'],
            'bank_iban'         => ['nullable', 'string', 'max:34'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($agent->avatar_url && Storage::disk('public')->exists($agent->avatar_url)) {
                Storage::disk('public')->delete($agent->avatar_url);
            }
            $data['avatar_url'] = $request->file('avatar')->store('delivery/avatars', 'public');
        }

        unset($data['avatar']);

        $agent->update($data);

        return back()->with('success', 'تم تحديث الملف الشخصي');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'min:8'],
        ]);

        auth()->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'تم تحديث كلمة المرور');
    }

    /**
     * رفع وثيقة جديدة (KYC).
     */
    public function uploadDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:national_id_front,national_id_back,driver_license,vehicle_image,vehicle_registration,insurance'],
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        $agent = auth()->user()->deliveryAgent;
        $path = $request->file('file')->store('delivery/documents', 'public');

        $field = match($data['type']) {
            'national_id_front'   => 'national_id_front',
            'national_id_back'    => 'national_id_back',
            'driver_license'      => 'driver_license_image',
            default                => null,
        };

        if ($field) {
            $agent->update([$field => $path]);
        } else {
            // داخل vehicle JSON
            $vehicle = $agent->vehicle ?? [];
            $vehicle[$data['type'] . '_image'] = $path;
            $agent->update(['vehicle' => $vehicle]);
        }

        $agent->update(['kyc_status' => 'pending']);

        return back()->with('success', 'تم رفع الوثيقة. ستُراجع قريباً.');
    }
}