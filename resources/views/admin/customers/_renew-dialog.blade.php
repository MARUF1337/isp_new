@push('styles')
<style>
#renewal {width:min(560px,94vw);margin:12vh auto auto;padding:0;border:0;border-radius:4px;background:#35404b;color:#ced8e3;font-size:15px}
#renewal::backdrop {background:rgba(221,227,232,.56)}
#renewal header {display:flex;justify-content:space-between;background:#424f5c;padding:18px;font-size:20px;font-weight:600}
#renewal form {padding:27px;display:grid;gap:16px}
#renewal input:not([type=checkbox]) {display:block;margin-top:10px;width:100%;background:#3b4651;border:1px solid #52606d;border-radius:4px;height:42px;color-scheme:dark}
#renewal input[type=checkbox] {width:18px;height:18px;margin-right:6px;border-radius:4px}
#renewal small {display:block;margin-top:6px}
#renewal button[type=submit] {justify-self:end;padding:10px 18px;background:#159972;color:white;border-radius:3px}
</style>
@endpush
<dialog id="renewal" aria-labelledby="renew-title" data-today="{{ App\Models\Package::calendarNow()->toDateString() }}"
    x-data="{
        full:false, calendar:false, days:'', until:'', starts:[],
        shift(start, n) {
            const date = new Date(start+'T00:00:00Z');
            date.setUTCDate(date.getUTCDate()+Number(n));
            return date;
        },
        get dates() {
            if (!this.days || this.days > 36500 || this.days < 1 || !Number.isInteger(Number(this.days))) return '';
            return this.starts.map(start => this.shift(start,this.days).toLocaleDateString('en-GB',
                {weekday:'short', day:'numeric', month:'short', year:'numeric', timeZone:'UTC'})).join(', ');
        }
    }"
    @prepare="starts=$event.detail; full=false; calendar=false; days=''; until=''">
    <header><h2 id="renew-title">Renewal Selection</h2>
        <button type="button" aria-label="Close" @click="$el.closest('dialog').close()">×</button>
    </header>
    <form method="post" action="{{ route('admin.customers.renew-preview') }}">
        @csrf
        <div hidden class="renew-ids"></div>
        <input type="hidden" name="pending" value="{{ (int) $pending }}">
        <label><input type="checkbox" name="full_month" value="1" x-model="full" @change="calendar=false"> Full Month</label>
        <small x-show="full">One monthly bill per account. Unused days carry over. If the date is unavailable, expiry falls on the last day of the month.</small>
        <label x-show="!calendar && !full">Enter Renewal Days
            <input type="number" name="days" min="1" max="36500" required :disabled="calendar || full" x-model="days" autofocus>
            <small x-show="dates" x-text="'Renewal date: '+dates"></small>
        </label>
        <label x-show="!full"><input type="checkbox" x-model="calendar"> Select From Calendar</label>
        <label x-show="calendar && !full">Select Renewal Date
            <input type="date" name="until" required :disabled="!calendar || full" x-model="until"
                :min="starts.length ? shift(starts.at(-1),1).toISOString().slice(0,10) : ''">
        </label>
        <button type="submit">Confirm</button>
    </form>
</dialog>
