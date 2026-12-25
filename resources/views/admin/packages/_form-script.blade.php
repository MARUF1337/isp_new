<script>
(() => {
    const form = document.getElementById('packageForm');
    const colorPicker = document.getElementById('colorPicker');
    const colorTrigger = colorPicker.querySelector('summary');

    function refreshColor() {
        const color = form.elements.color.value;
        document.getElementById('colorCode').textContent = color;
        document.getElementById('colorPreview').style.backgroundColor = color;
    }

    colorPicker.addEventListener('change', refreshColor);
    colorPicker.addEventListener('click', event => {
        if (event.target.matches('input[name=color]')) {
            refreshColor();
            colorPicker.open = false;
            colorTrigger.focus();
        }
    });
    colorPicker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && colorPicker.open) {
            colorPicker.open = false;
            colorTrigger.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!colorPicker.contains(event.target)) colorPicker.open = false;
    });
    const unit = form.elements.validity_unit;
    const days = form.elements.validity;
    const monthLength = document.getElementById('monthLength');
    const timeZone = form.dataset.timezone;
    const monthName = new Intl.DateTimeFormat('en-US', { timeZone, month: 'long', year: 'numeric' });
    const monthNumber = new Intl.DateTimeFormat('en-US', { timeZone, month: 'numeric', year: 'numeric' });
    let monthTimer;

    function refreshValidity() {
        clearTimeout(monthTimer);
        days.disabled = unit.value !== 'days';
        document.getElementById('manualValidity').hidden = days.disabled;
        document.getElementById('monthlyValidity').hidden = unit.value !== 'months';
        if (unit.value !== 'months') return;

        const now = new Date();
        const parts = Object.fromEntries(monthNumber.formatToParts(now).map(part => [part.type, part.value]));
        const length = new Date(Date.UTC(Number(parts.year), Number(parts.month), 0)).getUTCDate();
        monthLength.textContent = monthName.format(now) + ' · ' + length + ' days';
        monthTimer = setTimeout(refreshValidity, 60000 - now.getTime() % 60000);
    }

    unit.addEventListener('change', refreshValidity);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshValidity();
    });

    const router = form.elements.router_id;
    const protocol = form.elements.connection_type;
    const profiles = document.getElementById('profileSelect');
    const reload = document.getElementById('fetchBtn');
    const newName = document.getElementById('newProfileName');
    const status = document.getElementById('fetchStatus');
    const initialRouter = router.value;
    const initialProtocol = protocol.value;
    const newProfile = '__new__';
    let requestNumber = 0;

    function toggleNewName() {
        const creating = profiles.value === newProfile;
        document.getElementById('newProfileWrap').hidden = !creating;
        newName.disabled = !creating;
        if (creating) {
            profiles.removeAttribute('name');
        } else {
            profiles.name = 'profile_name';
        }
    }

    function showProfiles(rows, selected) {
        profiles.replaceChildren(new Option('Select a profile', ''));
        for (const row of rows) {
            const label = row.rate_limit ? row.name + ' — ' + row.rate_limit : row.name;
            profiles.add(new Option(label, row.name));
        }
        if (selected && selected !== newProfile && !rows.some(row => row.name === selected)) {
            profiles.add(new Option(selected, selected));
        }
        if (router.value && protocol.value) {
            profiles.add(new Option('Create new profile on the router…', newProfile));
        }
        profiles.value = selected;
        toggleNewName();
    }

    async function fetchProfiles() {
        const currentRequest = ++requestNumber;
        if (!router.value || !protocol.value) {
            reload.disabled = true;
            status.textContent = 'Choose a server and protocol to load profiles.';
            return;
        }

        reload.disabled = true;
        status.textContent = 'Loading profiles…';
        try {
            const response = await fetch(form.dataset.profilesUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({ router_id: router.value, connection_type: protocol.value }),
            });
            const data = await response.json();
            if (currentRequest !== requestNumber) return;
            if (!response.ok || !data.ok) throw new Error(data.message || 'Could not load profiles.');
            showProfiles(data.profiles, profiles.value);
            status.textContent = data.profiles.length ? data.profiles.length + ' profile(s) loaded.' : 'No profiles found. You can create a new one.';
        } catch (error) {
            if (currentRequest === requestNumber) status.textContent = error.message || 'Could not load profiles.';
        } finally {
            if (currentRequest === requestNumber) reload.disabled = false;
        }
    }

    function loadMapping() {
        const initial = router.value === initialRouter && protocol.value === initialProtocol;
        newName.value = '';
        showProfiles([], initial ? profiles.dataset.initial : '');
        fetchProfiles();
    }

    profiles.addEventListener('change', () => {
        toggleNewName();
        if (!newName.disabled) newName.focus();
    });
    reload.addEventListener('click', fetchProfiles);
    router.addEventListener('change', loadMapping);
    protocol.addEventListener('change', loadMapping);
    form.addEventListener('reset', () => setTimeout(() => {
        refreshColor();
        colorPicker.open = false;
        refreshValidity();
        loadMapping();
    }, 0));

    refreshValidity();
    loadMapping();
})();
</script>
