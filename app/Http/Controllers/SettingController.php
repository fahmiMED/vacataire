<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SettingController extends Controller
{
    private const KEYS = [
        'institution_name_fr', 'institution_name_ar', 'institution_name_en', 'city', 'default_max_groups',
        'default_hourly_rate', 'currency', 'signatory_name', 'signatory_title', 'contract_prefix',
    ];

    public function edit()
    {
        $values = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]);

        return view('settings', compact('values'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'institution_name_fr' => 'required|string|max:255',
            'institution_name_ar' => 'nullable|string|max:255',
            'institution_name_en' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'default_max_groups' => 'required|integer|min:1|max:20',
            'default_hourly_rate' => 'required|numeric|min:0',
            'currency' => 'required|string|max:5',
            'signatory_name' => 'nullable|string|max:255',
            'signatory_title' => 'nullable|string|max:255',
            'contract_prefix' => 'required|string|max:30|regex:/^[A-Za-z0-9\-_]+$/',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,svg,webp|max:2048',
        ]);

        foreach (self::KEYS as $key) {
            Setting::set($key, $data[$key] ?? null);
        }

        if ($request->hasFile('logo')) {
            $dir = public_path('uploads');
            File::ensureDirectoryExists($dir);
            $old = Setting::get('logo_path');
            $name = 'logo-'.time().'.'.$request->file('logo')->getClientOriginalExtension();
            $request->file('logo')->move($dir, $name);
            Setting::set('logo_path', 'uploads/'.$name);
            if ($old && str_starts_with($old, 'uploads/')) {
                File::delete(public_path($old));
            }
        }

        return back()->with('success', __('app.saved'));
    }
}
