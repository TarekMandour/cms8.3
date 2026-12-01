<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;

class SettingsController extends Controller
{
    public function edit()
    {
        $settings = Setting::get();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(SettingsRequest $request)
    {
        foreach ($request->input('data', []) as $key => $value) {
            $setting = Setting::where('key', $key)->first();

            if (! $setting) {
                continue;
            }

            $setting->value = is_array($value) ? implode(',', $value) : $value;
            $setting->save();
        }

        foreach (SettingsRequest::MEDIA_KEYS as $key) {
            $setting = Setting::where('key', $key)->first();

            if ($setting && $request->hasFile($key) && $request->file($key)->isValid()) {
                $setting->addMediaFromRequest($key)->toMediaCollection($key);
            }
        }

        return redirect(route('admin.settings.edit'))->with('message', __('lang.update_success'))->with('status', 'success');
    }
}
