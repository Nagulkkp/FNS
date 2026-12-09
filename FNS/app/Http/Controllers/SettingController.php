<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['setting' => Setting::current()]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $setting = Setting::current();
        $data = $request->safe()->except('logo');
        $data['privacy_mode'] = $request->boolean('privacy_mode');

        if ($request->hasFile('logo')) {
            if ($setting->logo) {
                Storage::disk('public')->delete($setting->logo);
            }
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $setting->update($data);

        return back()->with('success', 'Settings updated successfully.');
    }
}
