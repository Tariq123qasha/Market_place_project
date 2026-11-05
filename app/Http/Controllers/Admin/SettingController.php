<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settingService) {}

    public function edit(): View
    {
        $settings = Setting::all()->groupBy('group');
        return view('admin.cms.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        foreach ($request->except('_token', '_method') as $key => $value) {
            $this->settingService->set($key, $value, $request->input("group_{$key}", 'general'), 'text');
        }

        return back()->with('success', 'تم تحديث الإعدادات');
    }
}