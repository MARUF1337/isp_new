@php
    $editing = $package->exists;
    $field = 'block w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500/25 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500';
    $label = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
    $unit = old('validity_unit', $package->hasMultiMonthTerm() ? 'existing_months' : ($package->validity_unit ?? 'days'));
    $routerId = old('router_id', $package->router_id);
    $protocol = old('connection_type', $package->connection_type);
    $sameMapping = $editing && $routerId == $package->router_id && $protocol === $package->connection_type;
    $profile = old('profile_name', $sameMapping ? $package->routerProfile?->name : '');
    $colors = $package->cardColors();
    $savedColor = strtolower($package->color ?? '');
    $defaultColor = isset($colors[$savedColor]) ? $savedColor : '#94a3b8';
    $submittedColor = old('color', $defaultColor);
    $color = is_string($submittedColor) && isset($colors[$submittedColor]) ? $submittedColor : $defaultColor;
    $enabled = old('is_active', $package->is_active ?? true);
@endphp

<div class="max-w-3xl">
    <h1 class="mb-4 text-xl font-bold text-slate-900 dark:text-white">{{ $title }}</h1>
    <form id="packageForm" method="POST"
        action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}"
        data-profiles-url="{{ $editing ? route('admin.packages.fetch-profiles.for', $package) : route('admin.packages.fetch-profiles') }}"
        data-timezone="{{ $calendar->timezoneName }}"
        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700/60 dark:bg-slate-900/60 sm:p-6">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <div>
            <label for="planName" class="{{ $label }}">Plan Name <span class="text-rose-500">*</span></label>
            <input id="planName" name="name" required maxlength="255" value="{{ old('name', $package->name) }}"
                placeholder="Enter Plan Name" class="{{ $field }}">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="monthlyPrice" class="{{ $label }}">Price (Tk) <span class="text-rose-500">*</span></label>
                <input id="monthlyPrice" type="number" name="monthly_price" min="0" step="0.01" required
                    value="{{ old('monthly_price', $package->monthly_price) }}" placeholder="Enter Plan Price" class="{{ $field }}">
            </div>
            <div>
                <label for="otc" class="{{ $label }}">OTC <span class="font-normal text-slate-500">(optional)</span></label>
                <input id="otc" type="number" name="otc" min="0" step="0.01" value="{{ old('otc', $package->otc ?? 0) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="speed" class="{{ $label }}">Speed (Mbps) <span class="text-rose-500">*</span></label>
                <input id="speed" type="number" name="speed_mbps" min="0.001" step="0.001" required
                    value="{{ old('speed_mbps', $editing ? $package->download_speed / 1000 : 10) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="volume" class="{{ $label }}">Data Volume (GB)</label>
                <input id="volume" type="number" name="volume_gb" min="0" value="{{ old('volume_gb', $editing ? $package->getVolumeGb() : '') }}"
                    placeholder="0" class="{{ $field }}">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="validityUnit" class="{{ $label }}">Validity Unit <span class="text-rose-500">*</span></label>
                <select id="validityUnit" name="validity_unit" required class="{{ $field }}">
                    <option value="days" @selected($unit === 'days')>Day</option>
                    <option value="months" @selected($unit === 'months')>Month</option>
                    @if($package->hasMultiMonthTerm())
                        <option value="existing_months" @selected($unit === 'existing_months')>Existing {{ $package->validity }}-month term</option>
                    @endif
                </select>
            </div>
            <div id="manualValidity" @if($unit !== 'days') hidden @endif>
                <label for="validityDays" class="{{ $label }}">Validity Days <span class="text-rose-500">*</span></label>
                <input id="validityDays" type="number" name="validity" min="1" required @disabled($unit !== 'days')
                    value="{{ old('validity', $package->validity_unit === 'days' ? $package->validity : 30) }}" class="{{ $field }}">
            </div>
            <div id="monthlyValidity" @if($unit !== 'months') hidden @endif>
                <label for="monthLength" class="{{ $label }}">Current Month</label>
                <output id="monthLength" class="{{ $field }}" aria-live="polite">{{ $calendar->format('F Y') }} · {{ $calendar->daysInMonth }} days</output>
            </div>
            <div>
                <label for="validityHour" class="{{ $label }}">Validity Hour <span class="font-normal text-slate-500">(optional)</span></label>
                <input id="validityHour" type="number" name="validity_hour" min="0" max="23" value="{{ old('validity_hour', $package->validity_hour ?? 0) }}" class="{{ $field }}">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="routerSelect" class="{{ $label }}">MikroTik Server <span class="text-rose-500">*</span></label>
                <select name="router_id" id="routerSelect" required class="{{ $field }}">
                    <option value="">Choose Server</option>
                    @foreach($routers as $router)
                        <option value="{{ $router->id }}" @selected($routerId == $router->id)>{{ $router->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="protocolSelect" class="{{ $label }}">Protocol <span class="text-rose-500">*</span></label>
                <select name="connection_type" id="protocolSelect" required class="{{ $field }}">
                    <option value="">Select Protocol</option>
                    <option value="pppoe" @selected($protocol === 'pppoe')>PPPoE</option>
                    <option value="hotspot" @selected($protocol === 'hotspot')>Hotspot</option>
                </select>
            </div>
            <div class="min-w-0">
                <label for="profileSelect" class="{{ $label }}">MikroTik Profile <span class="text-rose-500">*</span></label>
                <div class="flex gap-2">
                    <select name="profile_name" id="profileSelect" data-initial="{{ $profile }}" required class="{{ $field }}">
                        <option value="">Select a profile</option>
                        @if($profile)
                            <option selected value="{{ $profile }}">{{ $profile }}</option>
                        @endif
                    </select>
                    <button id="fetchBtn" type="button" disabled aria-label="Reload profiles" title="Reload profiles"
                        class="rounded-lg border border-slate-300 px-3 text-slate-600 hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    </button>
                </div>
                <div id="newProfileWrap" class="mt-2" hidden>
                    <label for="newProfileName" class="sr-only">New profile name</label>
                    <input id="newProfileName" name="profile_name" disabled required maxlength="255" placeholder="New profile name" class="{{ $field }}">
                </div>
                <p id="fetchStatus" aria-live="polite" class="mt-1.5 text-xs text-slate-500">Choose a server and protocol to load profiles.</p>
            </div>
            <div>
                <label for="planStatus" class="{{ $label }}">Plan Status</label>
                <select id="planStatus" name="is_active" class="{{ $field }}">
                    <option value="1" @selected($enabled)>Enabled</option>
                    <option value="0" @selected(!$enabled)>Disabled</option>
                </select>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <fieldset>
                <legend class="{{ $label }}">Plan Privacy</legend>
                <div class="flex gap-6 py-1.5">
                    @foreach(['private' => 'Private', 'public' => 'Public'] as $value => $name)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                            <input type="radio" name="privacy" value="{{ $value }}" class="accent-cyan-600"
                                @checked(old('privacy', $package->privacy ?? 'private') === $value)> {{ $name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend class="{{ $label }}">Card Color</legend>
                <details id="colorPicker" class="relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                        <span id="colorPreview" aria-hidden="true" class="h-5 w-5 rounded border border-black/10" style="background-color: {{ $color }}"></span>
                        <span id="colorCode" class="font-mono">{{ $color }}</span>
                        <i data-lucide="chevron-down" aria-hidden="true" class="ml-auto h-4 w-4"></i>
                    </summary>
                    <div class="absolute inset-x-0 top-full z-20 mt-1 grid grid-cols-6 gap-2 rounded-lg border border-slate-300 bg-white p-3 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                        @foreach($colors as $hex => $name)
                            <label class="cursor-pointer" title="{{ $name }} ({{ $hex }})">
                                <input type="radio" name="color" value="{{ $hex }}" aria-label="{{ $name }} ({{ $hex }})" @checked($color === $hex) class="peer sr-only">
                                <span style="background-color: {{ $hex }}" aria-hidden="true" class="flex h-8 items-center justify-center rounded-md border border-black/10 font-bold text-transparent peer-checked:text-white peer-checked:ring-2 peer-checked:ring-slate-500 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-cyan-500">✓</span>
                            </label>
                        @endforeach
                    </div>
                </details>
            </fieldset>
        </div>

        <div class="flex gap-3 pt-1">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                <i data-lucide="check-circle" class="h-4 w-4"></i> {{ $editing ? 'Update' : 'Create' }}
            </button>
            @if($editing)
                <a href="{{ route('admin.packages.index') }}" class="rounded-lg bg-slate-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-600">Cancel</a>
            @else
                <button type="reset" class="rounded-lg bg-slate-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-600">Reset</button>
            @endif
        </div>
    </form>
</div>

@push('scripts')
    @include('admin.packages._form-script')
@endpush
