@php
    $savedCoordinates = $customer->gps_latitude !== null && $customer->gps_longitude !== null
        ? $customer->gps_latitude.','.$customer->gps_longitude : '';
@endphp
<style>
#client-location{width:min(340px,94vw);margin:auto;padding:18px;border-radius:6px;border:0;box-shadow:0 16px 54px #0003;font-size:13px}
#client-location::backdrop{background:#17233380}
#client-location svg{width:16px;height:16px;display:inline-block;vertical-align:middle}
#client-location button{padding:8px 11px;border-radius:4px}
#client-location input{flex:1;min-width:0;background:transparent;padding:8px;border:1px solid #94a3b877;border-radius:4px 0 0 4px}
</style>
<dialog id="client-location" aria-labelledby="location-title" class="bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-100">
    <form method="post" action="{{ route('admin.customers.location', $customer) }}">
        @csrf
        @method('PATCH')
        <header class="flex items-center justify-between mb-5">
            <h2 id="location-title" class="font-semibold text-base"><i data-lucide="locate-fixed" class="text-blue-500"></i> Update Map Location</h2>
            <button type="button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
        </header>
        <p class="mb-3 font-semibold text-gray-500">{{ $customer->full_name }} ({{ $customer->customer_id }})</p>
        <label for="coordinates">Latitude, Longitude</label>
        <div class="flex mt-1">
            <input id="coordinates" name="coordinates" required maxlength="50" placeholder="e.g. 23.8103,90.4125"
                   value="{{ old('coordinates', $savedCoordinates) }}" aria-describedby="gps-status">
            <button type="button" id="detect-location" style="border:1px solid #94a3b8;border-radius:0 4px 4px 0" title="Use current device location" aria-label="Use current device location"><i data-lucide="locate-fixed"></i></button>
        </div>
        <p class="text-xs mt-1">Format: lat,lng e.g. 23.8103,90.4125</p>
        <p id="gps-status" role="status" class="mt-2">{{ $errors->first('coordinates') }}</p>
        <div class="flex justify-end gap-2 mt-6">
            <button type="submit" style="background:#307fe8;color:white"><i data-lucide="save"></i> Save Location</button>
            <button type="button" style="background:#69737d;color:white" onclick="this.closest('dialog').close()">Cancel</button>
        </div>
    </form>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('client-location');
    const field = dialog.querySelector('input[name="coordinates"]');
    const detect = dialog.querySelector('#detect-location');
    const status = dialog.querySelector('#gps-status');
    const save = dialog.querySelector('[type="submit"]');
    let request = 0;
    function reset() {
        request++;
        detect.disabled = save.disabled = false;
        status.textContent = '';
    }
    field.oninput = reset;
    dialog.onclose = () => {
        reset();
        field.value = @js($savedCoordinates);
    };
    detect.onclick = () => {
        if (!navigator.geolocation || !window.isSecureContext) {
            status.textContent = 'Use HTTPS for device location or enter coordinates manually.';
            return;
        }
        const id = ++request;
        detect.disabled = save.disabled = true;
        status.textContent = 'Getting current device location…';
        navigator.geolocation.getCurrentPosition(({coords}) => {
            if (request !== id) return;
            reset();
            field.value = coords.latitude.toFixed(7) + ',' + coords.longitude.toFixed(7);
        }, error => {
            if (request !== id) return;
            reset();
            status.textContent = error.code === 1 ? 'Allow location access or enter coordinates manually.' : 'Location unavailable. Try again or enter coordinates manually.';
        }, {enableHighAccuracy:true, timeout:12000});
    };
    @error('coordinates')
        dialog.showModal();
    @enderror
})();
</script>
