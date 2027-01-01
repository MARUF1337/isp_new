@extends('layouts.app')
@section('title', 'Edit OLT Device')

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $olt->name])

<form method="POST" action="{{ route('admin.olt.update', $olt) }}" class="max-w-xl"
      x-data="{
          proto: '{{ old('connection_protocol', $olt->connection_protocol) }}',
          snmpVer: '{{ old('snmp_version', $olt->snmp_version ?: '2c') }}',
          secLvl: '{{ old('snmp_security_level', $olt->snmp_security_level ?? '') }}',
          needWebPw: {{ filled($olt->web_password) ? 'false' : 'true' }},
          needTelnetPw: {{ filled($olt->telnet_password) ? 'false' : 'true' }},
          needCommunity: {{ filled($olt->snmp_community) ? 'false' : 'true' }},
          needAuthPw: {{ filled($olt->snmp_auth_password) ? 'false' : 'true' }},
          needPrivPw: {{ filled($olt->snmp_privacy_password) ? 'false' : 'true' }}
      }">
    @csrf
    @method('PUT')
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">OLT Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $olt->name) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Host / IP <span class="text-rose-500">*</span></label>
                <input type="text" name="host" value="{{ old('host', $olt->host) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Management Protocol <span class="text-rose-500">*</span></label>
                <select name="connection_protocol" x-model="proto" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(['snmp' => 'SNMP', 'telnet' => 'Telnet', 'web' => 'Web (HTTP/HTTPS)'] as $value => $label)<option value="{{ $value }}" @selected(old('connection_protocol', $olt->connection_protocol) === $value)>{{ $label }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Choose how this panel connects to the OLT — only the selected protocol's settings are shown below.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PON Type <span class="text-rose-500">*</span></label>
                <select name="pon_type" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="gpon" @selected(old('pon_type', $olt->pon_type ?? 'gpon') === 'gpon')>GPON</option>
                    <option value="epon" @selected(old('pon_type', $olt->pon_type) === 'epon')>EPON</option>
                </select>
                <p class="mt-1 text-xs text-gray-500">ONU sync uses the matching CLI commands (VSOL etc. differ between GPON and EPON).</p>
            </div>

            {{-- ============ SNMP ============ --}}
            <div class="md:col-span-2 pt-3 mt-1 border-t border-gray-100 dark:border-gray-700" x-show="proto === 'snmp'" x-cloak>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">SNMP Settings</h3>
                <p class="text-xs text-gray-500">Counters, status and ONU info are polled over SNMP (UDP).</p>
            </div>
            <div x-show="proto === 'snmp'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMP Port <span class="text-rose-500">*</span></label>
                <input type="number" name="snmp_port" value="{{ old('snmp_port', $olt->snmp_port) }}" min="1" max="65535" :required="proto === 'snmp'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'snmp'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMP Version <span class="text-rose-500">*</span></label>
                <select name="snmp_version" x-model="snmpVer" :required="proto === 'snmp'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(['1', '2c', '3'] as $v)<option value="{{ $v }}" @selected(old('snmp_version', $olt->snmp_version ?: '2c') === $v)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div x-show="proto === 'snmp' && snmpVer !== '3'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMP Community @if(filled($olt->snmp_community))<span class="text-xs text-emerald-600">configured; leave blank to keep</span>@endif</label>
                <input type="password" name="snmp_community" autocomplete="new-password" :required="proto === 'snmp' && snmpVer !== '3' && needCommunity" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Username <span class="text-rose-500">*</span></label>
                <input type="text" name="snmp_username" value="{{ old('snmp_username', $olt->snmp_username) }}" autocomplete="off" :required="proto === 'snmp' && snmpVer === '3'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Security Level <span class="text-rose-500">*</span></label>
                <select name="snmp_security_level" x-model="secLvl" :required="proto === 'snmp' && snmpVer === '3'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select —</option>
                    @foreach(['noAuthNoPriv', 'authNoPriv', 'authPriv'] as $level)<option value="{{ $level }}" @selected(old('snmp_security_level', $olt->snmp_security_level) === $level)>{{ $level }}</option>@endforeach
                </select>
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3' && (secLvl === 'authNoPriv' || secLvl === 'authPriv')" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Auth Protocol <span class="text-rose-500">*</span></label>
                <select name="snmp_auth_protocol" :required="proto === 'snmp' && snmpVer === '3' && (secLvl === 'authNoPriv' || secLvl === 'authPriv')" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select —</option>
                    <option value="MD5" @selected(old('snmp_auth_protocol', $olt->snmp_auth_protocol) === 'MD5')>MD5</option>
                    <option value="SHA" @selected(old('snmp_auth_protocol', $olt->snmp_auth_protocol) === 'SHA')>SHA</option>
                    <option value="SHA256" @selected(old('snmp_auth_protocol', $olt->snmp_auth_protocol) === 'SHA256')>SHA-256</option>
                </select>
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3' && (secLvl === 'authNoPriv' || secLvl === 'authPriv')" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Auth Password @if(filled($olt->snmp_auth_password))<span class="text-xs text-emerald-600">configured; leave blank to keep</span>@endif</label>
                <input type="password" name="snmp_auth_password" autocomplete="new-password" :required="proto === 'snmp' && snmpVer === '3' && (secLvl === 'authNoPriv' || secLvl === 'authPriv') && needAuthPw" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3' && secLvl === 'authPriv'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Privacy Protocol <span class="text-rose-500">*</span></label>
                <select name="snmp_privacy_protocol" :required="proto === 'snmp' && snmpVer === '3' && secLvl === 'authPriv'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select —</option>
                    @foreach(['DES', 'AES'] as $protocol)<option value="{{ $protocol }}" @selected(old('snmp_privacy_protocol', $olt->snmp_privacy_protocol) === $protocol)>{{ $protocol }}</option>@endforeach
                </select>
            </div>
            <div x-show="proto === 'snmp' && snmpVer === '3' && secLvl === 'authPriv'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SNMPv3 Privacy Password @if(filled($olt->snmp_privacy_password))<span class="text-xs text-emerald-600">configured; leave blank to keep</span>@endif</label>
                <input type="password" name="snmp_privacy_password" autocomplete="new-password" :required="proto === 'snmp' && snmpVer === '3' && secLvl === 'authPriv' && needPrivPw" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>

            {{-- ============ WEB ============ --}}
            <div class="md:col-span-2 pt-3 mt-1 border-t border-gray-100 dark:border-gray-700" x-show="proto === 'web'" x-cloak>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Web Settings</h3>
                <p class="text-xs text-gray-500">Management over the OLT's HTTP/HTTPS web interface.</p>
            </div>
            <div x-show="proto === 'web'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Web Protocol <span class="text-rose-500">*</span></label>
                <select name="web_protocol" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="http" @selected(old('web_protocol', $olt->web_protocol) === 'http')>HTTP</option>
                    <option value="https" @selected(old('web_protocol', $olt->web_protocol) === 'https')>HTTPS</option>
                </select>
            </div>
            <div x-show="proto === 'web'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Web Port <span class="text-rose-500">*</span></label>
                <input type="number" name="web_port" value="{{ old('web_port', $olt->web_port) }}" min="1" max="65535" :required="proto === 'web'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'web'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Web Username <span class="text-rose-500">*</span></label>
                <input type="text" name="web_username" value="{{ old('web_username', $olt->web_username) }}" autocomplete="off" :required="proto === 'web'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'web'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Web Password @if(filled($olt->web_password))<span class="text-xs text-emerald-600">configured; leave blank to keep</span>@endif</label>
                <input type="password" name="web_password" autocomplete="new-password" :required="proto === 'web' && needWebPw" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>

            {{-- ============ TELNET ============ --}}
            <div class="md:col-span-2 pt-3 mt-1 border-t border-gray-100 dark:border-gray-700" x-show="proto === 'telnet'" x-cloak>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Telnet Settings</h3>
                <p class="text-xs text-gray-500">CLI access over Telnet for provisioning commands.</p>
            </div>
            <div x-show="proto === 'telnet'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Telnet Port <span class="text-rose-500">*</span></label>
                <input type="number" name="telnet_port" value="{{ old('telnet_port', $olt->telnet_port) }}" min="1" max="65535" :required="proto === 'telnet'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'telnet'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Telnet Username <span class="text-rose-500">*</span></label>
                <input type="text" name="telnet_username" value="{{ old('telnet_username', $olt->telnet_username) }}" autocomplete="off" :required="proto === 'telnet'" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div x-show="proto === 'telnet'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Telnet Password @if(filled($olt->telnet_password))<span class="text-xs text-emerald-600">configured; leave blank to keep</span>@endif</label>
                <input type="password" name="telnet_password" autocomplete="new-password" :required="proto === 'telnet' && needTelnetPw" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>

            {{-- ============ DEVICE INFO ============ --}}
            <div class="md:col-span-2 pt-3 mt-1 border-t border-gray-100 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Device Information</h3>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Brand</label>
                <select name="brand" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select —</option>
                    @foreach(['Huawei', 'ZTE', 'VSOL', 'C-Data', 'BDCOM', 'AVEIS', 'Other'] as $b)<option value="{{ $b }}" @selected(old('brand', $olt->brand) === $b)>{{ $b }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Model</label>
                <input type="text" name="model" value="{{ old('model', $olt->model) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Firmware Version</label>
                <input type="text" name="firmware_version" value="{{ old('firmware_version', $olt->firmware_version) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Zone</label>
                <select name="zone_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($zones as $zone)<option value="{{ $zone->id }}" @selected(old('zone_id', $olt->zone_id) == $zone->id)>{{ $zone->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Location</label>
                <input type="text" name="location" value="{{ old('location', $olt->location) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('description', $olt->description) }}</textarea>
            </div>
            <div class="flex items-end pb-1">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $olt->is_enabled)) class="rounded border-gray-300 text-sky-600"> Enabled
                </label>
            </div>
        </div>
        <div class="flex items-center gap-3 pt-4 mt-4 border-t border-gray-200 dark:border-gray-700">
            <button type="submit" class="px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Update OLT</button>
            <a href="{{ route('admin.olt.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
        </div>
    </div>
</form>
@endsection
