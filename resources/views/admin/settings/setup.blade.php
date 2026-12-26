@use('App\Models\Setting')

@extends('layouts.app')
@section('title', 'Account Settings')

@section('content')
@include('admin.partials._page-header', ['title' => 'Account Settings', 'subtitle' => 'Configure company details, MikroTik profiles and SMS templates'])

<form method="POST" action="{{ route('admin.settings.save-setup') }}" class="space-y-6">
    @csrf

    <section class="bg-white dark:bg-gray-800 rounded-xl border dark:border-gray-700 p-6 space-y-4">
        <h2 class="text-lg font-semibold">MikroTik Expired Profile</h2>
        <p class="text-sm text-gray-500">Create Only uses this profile until the first renewal. Sync router profiles to refresh the list. Leave blank to keep pending accounts off the router.</p>
        @error('expired_profiles') <p class="text-red-600">{{ $message }}</p> @enderror
        @forelse ($routers as $router)
            @foreach (['pppoe' => 'PPPoE', 'hotspot' => 'Hotspot'] as $type => $label)
                <label class="grid md:grid-cols-[200px_1fr] gap-2 items-center text-sm">
                    <span>{{ $router->name }} · {{ $label }}</span>
                    <select name="expired_profiles[{{ $router->id }}][{{ $type }}]" class="rounded-lg dark:bg-gray-900 border-gray-300">
                        <option value="">No pending profile</option>
                        @foreach ($router->routerProfiles->where('type', $type)->sortBy('name') as $profile)
                            <option value="{{ $profile->id }}" @selected(old("expired_profiles.$router->id.$type", $expiredProfiles[$router->id][$type] ?? null) == $profile->id)>{{ $profile->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        @empty
            <p>Add a MikroTik router to select profiles.</p>
        @endforelse
    </section>

    {{-- Company Profile --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Company Profile</h2>
        </div>
        <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-start">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-2">Company Name</label>
                <div>
                    <input type="text" name="settings[company_name]" value="{{ Setting::get('company_name', 'Minju Online') }}" disabled class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 text-sm cursor-not-allowed">
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Company name can only be changed by a super-admin.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Company Email</label>
                <input type="email" name="settings[company_email]" value="{{ Setting::get('company_email', 'maruf@minjuonline.com') }}" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Owner Phone No</label>
                <input type="text" name="settings[owner_phone]" value="{{ Setting::get('owner_phone', '01812390601') }}" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Support No</label>
                <input type="text" name="settings[support_no]" value="{{ Setting::get('support_no', '01812390601') }}" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Address</label>
                <input type="text" name="settings[address]" value="{{ Setting::get('address', 'Mawna Chowrasta, Sreepur, Gazipur') }}" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-start">
                <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-2">Logo</label>
                <div>
                    <div class="mb-2">
                        <img src="{{ Setting::get('company_logo', asset('images/logo.png')) }}" alt="Company Logo" class="h-10 rounded border border-gray-200 dark:border-gray-700 bg-white px-2 py-1">
                    </div>
                    <input type="file" name="logo" accept="image/*" class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-gray-100 dark:file:bg-gray-700 file:text-gray-700 dark:file:text-gray-300 hover:file:bg-gray-200 dark:hover:file:bg-gray-600">
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Upload a new image to replace the current logo.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- SMS Settings --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">SMS Settings</h2>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="flex" aria-label="SMS tabs">
                @foreach(['general' => 'General', 'ppp' => 'PPP Template', 'hotspot' => 'Hotspot Template', 'alert' => 'Alert Template'] as $key => $label)
                <button type="button" onclick="showSmsTab('{{ $key }}')" id="sms-tab-{{ $key }}" class="flex-1 px-4 py-3 text-sm font-medium border-b-2 {{ $loop->first ? 'border-sky-600 text-sky-600 bg-sky-50 dark:bg-sky-900/20' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">{{ $label }}</button>
                @endforeach
            </nav>
        </div>

        <div class="p-6">
            {{-- General Tab --}}
            <div id="sms-pane-general" class="sms-pane space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Available Placeholder</label>
                    <div class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900 rounded-lg p-3">{ClientName}, {ClientUsername}, {Sender}, {Amount}, {Fee}, {TxnNo}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}</div>
                </div>

                @foreach([
                    ['key' => 'sms_online_deposit_enabled', 'label' => 'Online Deposit SMS Template', 'placeholder' => '{ClientName}, {ClientUsername}, {Sender}, {Amount}, {Fee}, {TxnNo}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}'],
                    ['key' => 'sms_cash_deposit_enabled', 'label' => 'Cash Deposit SMS Template', 'placeholder' => '{ClientName}, {ClientUsername}, {Balance}, {Amount}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}'],
                    ['key' => 'sms_online_deposit2_enabled', 'label' => 'Online Deposit SMS Template', 'placeholder' => '{ClientName}, {ClientUsername}, {Balance}, {Amount}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}'],
                    ['key' => 'sms_cash_deposit2_enabled', 'label' => 'Cash Deposit SMS Template', 'placeholder' => '{ClientName}, {ClientUsername}, {Balance}, {Amount}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}'],
                    ['key' => 'sms_cash_deposit3_enabled', 'label' => 'Cash Deposit SMS Template', 'placeholder' => '{ClientName}, {ClientUsername}, {Balance}, {Amount}, {BillRef}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}'],
                    ['key' => 'sms_reseller_deposit_enabled', 'label' => 'Reseller Cash Deposit SMS Template', 'placeholder' => '{FromUser}, {ToUser}, {Amount}, {Description}'],
                ] as $i => $tpl)
                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-start">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-1">{{ $tpl['label'] }}</label>
                    <div class="pt-1">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[{{ $tpl['key'] }}]" value="0">
                            <input type="checkbox" name="settings[{{ $tpl['key'] }}]" value="1" @checked(Setting::get($tpl['key'], false)) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <div>
                        <textarea name="settings[{{ $tpl['key'] }}_text]" rows="3" placeholder="Enter SMS template..." class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 resize-none">{{ Setting::get($tpl['key'] . '_text', '') }}</textarea>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Available Placeholder: <span class="text-gray-500 dark:text-gray-400">{{ $tpl['placeholder'] }}</span></p>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- PPP Template Tab --}}
            <div id="sms-pane-ppp" class="sms-pane hidden space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Available Placeholder</label>
                    <div class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900 rounded-lg p-3">{ClientName}, {ClientUsername}, {ClientPassword}, {MobileNumber}, {ClientExpireDate}, {PlanPrice}, {PlanName}, {BillAmount}, {Balance}, {InvoiceNumber}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}</div>
                </div>

                @foreach([
                    ['key' => 'sms_ppp_create_enabled', 'label' => 'Create SMS Template', 'default' => "Dear {ClientName},\nWelcome to {ISPNickName} Wi-Fi Your username: {ClientUsername} and password: {ClientPassword}\nExpire: {ClientExpireDate}"],
                    ['key' => 'sms_ppp_renew_enabled', 'label' => 'Renew SMS Template', 'default' => "Dear {ClientName},\nYour connection has been activated. Thanks for being with us.\nExpire: {ClientExpireDate}\n- {ISPFullName}"],
                    ['key' => 'sms_ppp_extend_enabled', 'label' => 'Extend SMS Template', 'default' => "Dear {ClientName},\nYour connection has been activated. Thanks for being with us.\nExpire: {ClientExpireDate}\n- {ISPFullName}"],
                ] as $tpl)
                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-start">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-1">{{ $tpl['label'] }}</label>
                    <div class="pt-1">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[{{ $tpl['key'] }}]" value="0">
                            <input type="checkbox" name="settings[{{ $tpl['key'] }}]" value="1" @checked(Setting::get($tpl['key'], true)) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <textarea name="settings[{{ $tpl['key'] }}_text]" rows="4" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 resize-none">{{ Setting::get($tpl['key'] . '_text', $tpl['default']) }}</textarea>
                </div>
                @endforeach

                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Minimum Renewal Days For SMS</label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="settings[sms_min_renewal_days]" value="{{ Setting::get('sms_min_renewal_days', 15) }}" min="0" class="w-48 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Days</span>
                    </div>
                </div>
            </div>

            {{-- Hotspot Template Tab --}}
            <div id="sms-pane-hotspot" class="sms-pane hidden space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Available Placeholder</label>
                    <div class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900 rounded-lg p-3">{ClientName}, {ClientUsername}, {ClientPassword}, {MobileNumber}, {ClientExpireDate}, {BillAmount}, {Balance}, {InvoiceNumber}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}</div>
                </div>

                @foreach([
                    ['key' => 'sms_hotspot_create_enabled', 'label' => 'Create SMS Template', 'default' => "Dear {ClientName},\nWelcome to {ISPNickName} Wi-Fi Your username: {ClientUsername} and password: {ClientPassword}\nExpire: {ClientExpireDate}"],
                    ['key' => 'sms_hotspot_renew_enabled', 'label' => 'Renew SMS Template', 'default' => "Dear {ClientName},\nWelcome to {ISPNickName} Wi-Fi Your username: {ClientUsername} and password: {ClientPassword}\nExpire: {ClientExpireDate}"],
                ] as $tpl)
                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-start">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-1">{{ $tpl['label'] }}</label>
                    <div class="pt-1">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[{{ $tpl['key'] }}]" value="0">
                            <input type="checkbox" name="settings[{{ $tpl['key'] }}]" value="1" @checked(Setting::get($tpl['key'], true)) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <textarea name="settings[{{ $tpl['key'] }}_text]" rows="4" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 resize-none">{{ Setting::get($tpl['key'] . '_text', $tpl['default']) }}</textarea>
                </div>
                @endforeach
            </div>

            {{-- Alert Template Tab --}}
            <div id="sms-pane-alert" class="sms-pane hidden space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Available Placeholder</label>
                    <div class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900 rounded-lg p-3">{ClientName}, {ClientUsername}, {ClientPassword}, {MobileNumber}, {ClientExpireDate}, {BillAmount}, {MonthlyBillAmount}, {PlanName}, {RemainDays}, {Balance}, {DueBalance}, {InvoiceNumber}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Hotspot Alert</label>
                    <div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[sms_alert_hotspot]" value="0">
                            <input type="checkbox" name="settings[sms_alert_hotspot]" value="1" @checked(Setting::get('sms_alert_hotspot', true)) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <div></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">PPP Alert</label>
                    <div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[sms_alert_ppp]" value="0">
                            <input type="checkbox" name="settings[sms_alert_ppp]" value="1" @checked(Setting::get('sms_alert_ppp', true)) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <div></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Minimum Payment Duration For Alert</label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="settings[sms_alert_min_payment_days]" value="{{ Setting::get('sms_alert_min_payment_days', 7) }}" min="0" class="w-48 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Days</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Alert-1</label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="settings[sms_alert_1_days]" value="{{ Setting::get('sms_alert_1_days', 1) }}" min="0" class="w-48 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Day Before</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-[200px_1fr] gap-4 items-center">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Alert-2</label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="settings[sms_alert_2_days]" value="{{ Setting::get('sms_alert_2_days', 3) }}" min="0" class="w-48 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Day Before</span>
                    </div>
                </div>

                @foreach([
                    ['key' => 'sms_alert_expire1_enabled', 'label' => 'Expire Alert-1 SMS Template', 'default' => "Dear {ClientName},\nYour Internet validity will be expired on {ClientExpireDate}. Please renew it to stay connected.\nThanks\n{ISPFullName}"],
                    ['key' => 'sms_alert_expire2_enabled', 'label' => 'Expire Alert-2 SMS Template', 'default' => "Dear {ClientName},\nYour Internet validity will be expired on {ClientExpireDate}. Please renew it to stay connected.\nThanks\n{ISPFullName}"],
                    ['key' => 'sms_alert_after_expire_enabled', 'label' => 'After Expire SMS Template', 'default' => ''],
                ] as $tpl)
                <div class="grid grid-cols-1 md:grid-cols-[200px_40px_1fr] gap-4 items-start">
                    <label class="text-sm font-medium text-gray-600 dark:text-gray-400 pt-1">{{ $tpl['label'] }}</label>
                    <div class="pt-1">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[{{ $tpl['key'] }}]" value="0">
                            <input type="checkbox" name="settings[{{ $tpl['key'] }}]" value="1" @checked(Setting::get($tpl['key'], $tpl['default'] !== '')) class="sr-only peer">
                            <div class="w-9 h-5 bg-gray-300 dark:bg-gray-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                            <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                        </label>
                    </div>
                    <textarea name="settings[{{ $tpl['key'] }}_text]" rows="4" class="w-full rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 resize-none">{{ Setting::get($tpl['key'] . '_text', $tpl['default']) }}</textarea>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Note --}}
    <div class="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800 rounded-xl px-5 py-4 flex items-start gap-3">
        <i data-lucide="info" class="w-5 h-5 text-sky-600 dark:text-sky-400 shrink-0 mt-0.5"></i>
        <p class="text-sm text-sky-800 dark:text-sky-300"><span class="font-semibold">Note:</span> Changes to the above settings will take effect immediately after saving.</p>
    </div>

    {{-- Save --}}
    <div class="flex justify-end">
        <button type="submit" class="px-6 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 flex items-center gap-2">
            <i data-lucide="save" class="w-4 h-4"></i> Save Changes
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
function showSmsTab(name) {
    document.querySelectorAll('.sms-pane').forEach(p => p.classList.add('hidden'));
    document.getElementById('sms-pane-' + name).classList.remove('hidden');
    document.querySelectorAll('[id^="sms-tab-"]').forEach(t => {
        t.classList.remove('border-sky-600', 'text-sky-600', 'bg-sky-50', 'dark:bg-sky-900/20');
        t.classList.add('border-transparent', 'text-gray-500');
    });
    const active = document.getElementById('sms-tab-' + name);
    active.classList.add('border-sky-600', 'text-sky-600', 'bg-sky-50', 'dark:bg-sky-900/20');
    active.classList.remove('border-transparent', 'text-gray-500');
}
</script>
@endpush
