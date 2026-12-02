<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    public function edit(Request $request, string $scope = 'site'): View
    {
        abort_unless(in_array($scope, ['site', 'umkm']), 404);
        abort_unless($scope === 'site' ? ($request->user()->managesAccounts() || $request->user()->managesDepartments()) : $request->user()->managesUmkm(), 403);

        return view('content.site-settings', [
            'fields' => SiteContent::fields($scope),
            'settings' => SiteSetting::query()->pluck('value', 'key')->all(),
            'scope' => $scope,
        ]);
    }

    public function update(Request $request, string $scope = 'site'): RedirectResponse
    {
        abort_unless(in_array($scope, ['site', 'umkm']), 404);
        abort_unless($scope === 'site' ? ($request->user()->managesAccounts() || $request->user()->managesDepartments()) : $request->user()->managesUmkm(), 403);
        $rules = [];
        foreach (SiteContent::fields($scope) as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'checkbox' => ['required', 'boolean'],
                'textarea' => ['required', 'string', 'max:5000'],
                default => ['required', 'string', 'max:2000'],
            };
        }

        $data = $request->validate($rules);
        foreach (SiteContent::fields($scope) as $key => $field) {
            if ($field['type'] === 'image') {
                unset($data[$key]);
                if ($request->hasFile($key)) {
                    $previousPath = SiteSetting::query()->where('key', $key)->value('value');
                    $data[$key] = $request->file($key)->store('site', 'public');
                    if ($previousPath && ! str_starts_with($previousPath, 'image/')) {
                        Storage::disk('public')->delete($previousPath);
                    }
                }
            }

            if (array_key_exists($key, $data)) {
                SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $data[$key]]);
            }
        }

        return redirect()->route($scope === 'umkm' ? 'umkm-admin.settings' : 'site-settings.edit')->with('success', 'Tampilan situs berhasil diperbarui.');
    }
}
