<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'values' => array_merge(Setting::defaults(), Setting::all_values()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:120'],
            'restaurant_name_ar' => ['nullable', 'string', 'max:120'],
            'restaurant_address' => ['nullable', 'string', 'max:200'],
            'restaurant_address_ar' => ['nullable', 'string', 'max:200'],
            'restaurant_phone' => ['nullable', 'string', 'max:40'],
            'restaurant_email' => ['nullable', 'email', 'max:120'],
            'restaurant_tax_number' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'max:8'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:200'],
            'receipt_footer_ar' => ['nullable', 'string', 'max:200'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return back()->with('status', __('app.settings.updated'));
    }
}
