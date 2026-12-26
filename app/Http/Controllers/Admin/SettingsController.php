<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use App\Models\Router;
use App\Models\RouterProfile;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function index(string $group = 'general')
    {
        $groups = ['general', 'billing', 'mikrotik', 'appearance', 'notifications'];
        abort_unless(in_array($group, $groups), 404);

        return view('admin.settings.index', [
            'group' => $group,
            'groups' => $groups,
            'settings' => Setting::byGroup($group)->orderBy('key')->get(),
            'widgets' => Setting::get('dashboard.widgets', [
                'customers' => true, 'billing' => true, 'network' => true, 'charts' => true,
            ]),
        ]);
    }

    public function save(Request $request)
    {
        // Theme toggle posts JSON without a group payload
        if ($request->isJson() && $request->has('theme')) {
            $theme = $request->input('theme') === 'dark' ? 'dark' : 'light';
            session(['theme' => $theme]);

            return response()->json(['ok' => true, 'theme' => $theme]);
        }

        $data = $request->validate([
            'group' => 'required|string|in:general,billing,mikrotik,appearance,notifications',
            'settings' => 'nullable|array',
            'settings.*' => 'nullable',
            'widgets' => 'nullable|array',
        ]);

        foreach ($data['settings'] ?? [] as $key => $value) {
            $setting = Setting::where('key', $key)->first();
            if (!$setting || $key === 'expired_profiles') {
                continue;
            }

            // Restore original type (checkbox absent = false; numeric casts)
            $cast = $setting->type ?? 'text';
            $value = match ($cast) {
                'boolean' => (bool) $value,
                'integer' => (int) $value,
                'float', 'decimal' => (float) $value,
                default => $value,
            };

            Setting::set($key, $value, $data['group']);
        }

        if (($data['widgets'] ?? false) && $data['group'] === 'appearance') {
            Setting::set('dashboard.widgets', array_map(fn ($v) => (bool) $v, $data['widgets']), 'appearance');
        }

        if ($request->boolean('redirect_back')) {
            return back()->with('success', 'Settings saved.');
        }

        return redirect()->route('admin.settings.index', $data['group'])->with('success', 'Settings saved.');
    }

    public function setup()
    {
        $settings = Setting::whereIn('group', ['setup', 'sms'])->orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.setup', [
            'routers' => Router::with('routerProfiles')->orderBy('name')->get(),
            'expiredProfiles' => Setting::get('expired_profiles', []),
            'company' => $settings->get('setup', collect()),
            'sms' => $settings->get('sms', collect()),
        ]);
    }

    public function saveSetup(Request $request)
    {
        $data = $request->validate([
            'settings' => 'nullable|array',
            'settings.*' => 'nullable',
            'expired_profiles' => 'array',
            'expired_profiles.*' => 'array:pppoe,hotspot',
            'expired_profiles.*.*' => 'nullable|integer',
        ]);

        if (isset($data['expired_profiles'])) {
            $selected = [];
            foreach ($data['expired_profiles'] as $routerId => $types) {
                foreach (array_filter($types) as $type => $id) {
                    $profile = RouterProfile::find($id);
                    if (!$profile || (string) $profile->router_id !== (string) $routerId || $profile->type !== $type) {
                        throw ValidationException::withMessages(['expired_profiles' => 'Select a matching profile for this router and connection type.']);
                    }
                    $selected[$routerId][$type] = $profile->id;
                }
            }
            Setting::set('expired_profiles', $selected, 'setup');
        }

        foreach ($data['settings'] ?? [] as $key => $value) {
            $setting = Setting::where('key', $key)->first();
            if (!$setting || $key === 'expired_profiles') {
                continue;
            }

            $cast = $setting->type ?? 'text';
            $value = match ($cast) {
                'boolean' => (bool) $value,
                'integer' => (int) $value,
                'float', 'decimal' => (float) $value,
                default => $value,
            };

            $group = in_array($key, ['company_name', 'company_email', 'owner_phone', 'support_no', 'address', 'company_logo'], true) ? 'setup' : 'sms';
            Setting::set($key, $value, $group);
        }

        return back()->with('success', 'Settings saved.');
    }
}
