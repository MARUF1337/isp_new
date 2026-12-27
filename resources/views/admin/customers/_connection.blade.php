<style>
#traffic-panel{margin:auto;background:#101b31;color:#edf5ff;border:none;border-radius:18px;padding:clamp(16px,3vw,28px);width:min(94vw,780px);box-shadow:0 24px 80px #02061755}
#traffic-panel::backdrop{background:#071220aa;backdrop-filter:blur(3px)}
#traffic-panel header,#traffic-panel footer{display:flex;justify-content:space-between;gap:12px;align-items:center}
#traffic-panel small,#traffic-panel footer{font-size:12px;color:#a6bad5}
#traffic-panel header button{width:34px;height:34px;background:#ffffff10;border-radius:50%}
#traffic-panel .rates{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:24px 0 12px}
#traffic-panel .rates div{background:#ffffff06;border:1px solid #ffffff12;border-radius:12px;padding:14px;font-size:13px}
#traffic-panel strong{display:block;font-size:clamp(16px,3vw,28px);font-variant-numeric:tabular-nums}
#traffic-panel canvas{width:100%;height:clamp(180px,35vh,310px);display:block;margin-bottom:12px}
</style>
<dialog id="traffic-panel" aria-label="Live user traffic">
    <header>
        <div><h2 class="text-lg font-semibold">User Traffic</h2>
        <small>{{ $customer->full_name }} · {{ $customer->pppoe_username }}</small></div>
        <button type="button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
    </header>
    <div class="rates">
        <div style="color:#37e0bb">↓ Download<strong id="traffic-down">—</strong></div>
        <div style="color:#97a9ff">↑ Upload<strong id="traffic-up">—</strong></div>
    </div>
    <canvas aria-label="Download and upload speeds over the past minute"></canvas>
    <footer><span id="traffic-state" role="status"></span><span>Last 60 seconds</span></footer>
</dialog>
<script>
(() => {
    const panel = document.getElementById('traffic-panel');
    @if($customer->connection_type === 'pppoe' && $customer->router && $customer->pppoe_username)
    const statusCell = document.getElementById('live-status');
    const setField = (id, value) => document.getElementById(id).textContent = value || '—';
    function formatUsage(bytes) {
        if (bytes == null) return '—';
        const unit = Math.min(4, Math.floor(Math.log(Math.max(1, bytes)) / Math.log(1024)));
        return (bytes / 1024 ** unit).toFixed(unit ? 2 : 0) + ' ' + ['B','KB','MB','GB','TB'][unit];
    }
    async function refreshSession() {
        try {
            if (document.hidden) return;
            const response = await fetch(@js(route('admin.customers.traffic', [$customer, 'info'=>1])), {
                cache:'no-store', headers:{Accept:'application/json'}
            });
            if (!response.ok) throw new Error();
            const info = await response.json();
            statusCell.textContent = info.online ? '● Online' : '● Offline';
            statusCell.classList.toggle('good', info.online);
            setField('live-mac', info.mac);
            setField('live-ip', info.ip || @js($customer->static_ip));
            setField('live-uptime', info.uptime?.replace(/([wdhms])(?=\d)/g, '$1 '));
            setField('live-data', formatUsage(info.bytes));
            if (info.lastLogout) setField('live-logout', info.lastLogout);
            if (info.savedMac !== undefined) setField('saved-mac', info.savedMac);
        } catch {
            statusCell.textContent = '● Live unavailable';
            statusCell.classList.remove('good');
        } finally {
            setTimeout(refreshSession, 15000);
        }
    }
    refreshSession();
    @endif
    const canvas = panel.querySelector('canvas');
    const state = document.getElementById('traffic-state');
    const down = document.getElementById('traffic-down');
    const up = document.getElementById('traffic-up');
    const samples = [];
    let previous, timer, request;
    const speed = n => n >= 1e9 ? (n/1e9).toFixed(2)+' Gbps' : n >= 1e6 ? (n/1e6).toFixed(2)+' Mbps' : (n/1000).toFixed(1)+' Kbps';

    function draw() {
        if (!panel.open) return;
        const w = canvas.clientWidth, h = canvas.clientHeight, ratio = window.devicePixelRatio || 1;
        canvas.width = w*ratio;
        canvas.height = h*ratio;
        const ctx = canvas.getContext('2d');
        ctx.scale(ratio,ratio);
        const peak = Math.max(10000,...samples.map(s => Math.max(s.download,s.upload)));
        const step = 10 ** Math.floor(Math.log10(peak));
        const top = Math.ceil(peak*1.08/step)*step;
        const bottom = h-26, left = 78, right = w-9;
        const y = rate => bottom-(bottom-12)*rate/top;
        const windowSeconds = Math.min(60, Math.max(10, Math.ceil(((samples.at(-1)?.time || 0)-(samples[0]?.time || 0))/10)*10));
        const x = age => right-(right-left)*age/windowSeconds;
        ctx.font = '11px system-ui';
        ctx.fillStyle = '#a6bad5';
        ctx.textAlign = 'right';
        for(let i=0;i<=4;i++){
            const value = top*i/4;
            ctx.fillText(i ? speed(value) : '0',left-9,y(value)+4);
            ctx.fillRect(left,y(value),right-left,0.15);
        }
        for(const t of [windowSeconds,Math.round(windowSeconds*2/3),Math.round(windowSeconds/3),0]) ctx.fillText(t ? '−'+t+'s' : 'Now',x(t)+ (t?12:0),h-5);
        if(!samples.length) return;
        const last = samples[samples.length-1];
        for(const [key,color] of [['download','#37e0bb'],['upload','#97a9ff']]){
            const path = new Path2D();
            for(const point of samples) path.lineTo(x(last.time-point.time),y(point[key]));
            ctx.strokeStyle = color;
            ctx.lineWidth = 2.3;
            ctx.lineJoin = 'round';
            ctx.stroke(path);
            path.lineTo(right,bottom);
            path.lineTo(x(last.time-samples[0].time),bottom);
            const gradient = ctx.createLinearGradient(0,0,0,bottom);
            gradient.addColorStop(0,color+'50');
            gradient.addColorStop(1,color+'05');
            ctx.fillStyle = gradient;
            ctx.fill(path);
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.arc(right,y(last[key]),3.5,0,2*Math.PI);
            ctx.fill();
        }
    }
    function clear(message) {
        samples.length = 0;
        previous = null;
        down.textContent = up.textContent = '—';
        state.textContent = message;
        draw();
    }
    function stop() {
        clearTimeout(timer);
        request?.abort();
    }
    async function poll() {
        if(!panel.open || document.hidden) return;
        request = new AbortController();
        const signal = request.signal;
        try {
            const response = await fetch(@js(route('admin.customers.traffic',$customer)), {signal,cache:'no-store',headers:{Accept:'application/json'}});
            if(!response.ok) throw new Error();
            const data = await response.json();
            if(signal.aborted) return;
            if(!data.online) clear('Offline · Waiting for connection');
            else {
                const elapsed = data.time-previous?.time;
                if(!previous || data.session!==previous.session || elapsed<=0 || elapsed>12 ||
                    data.download<previous.download || data.upload<previous.upload) clear('Connected · Measuring…');
                else {
                    const point = {time:data.time,download:(data.download-previous.download)*8/elapsed,upload:(data.upload-previous.upload)*8/elapsed};
                    if (!samples.length) samples.push({...point, time:previous.time});
                    samples.push(point);
                    while(point.time-samples[0].time>60) samples.shift();
                    down.textContent = speed(point.download);
                    up.textContent = speed(point.upload);
                    state.textContent = '● Live · '+new Date().toLocaleTimeString();
                    draw();
                }
                previous = data;
            }
        } catch {
            if(!signal.aborted) {
                previous = null;
                down.textContent = up.textContent = '—';
                state.textContent = 'Cannot read traffic · Retrying…';
            }
        } finally {
            if(!signal.aborted) timer = setTimeout(poll, previous ? 1500 : 5000);
        }
    }
    document.getElementById('show-traffic').onclick = () => {
        panel.showModal();
        clear('Connecting…');
        poll();
    };
    panel.onclose = stop;
    window.addEventListener('resize',draw);
    document.addEventListener('visibilitychange',()=>{
        stop();
        if(panel.open && !document.hidden){ clear('Connecting…'); poll(); }
    });

    const lock = document.getElementById('mac-lock');
    if (!lock) return;
    const endpoint = @js(route('admin.customers.mac',$customer));
    let action = '';
    async function syncMac(change) {
        lock.disabled = true;
        lock.textContent = 'Checking MAC…';
        try {
            const response = await fetch(endpoint+(change?'/'+change:''),{
                method:change?'POST':'GET', cache:'no-store',
                headers:{Accept:'application/json','X-CSRF-TOKEN':@js(csrf_token())}
            });
            const result = await response.json();
            if(!response.ok) throw new Error(result.message);
            action = result.mac ? 'unbind' : 'bind';
            lock.textContent = result.mac ? 'Unbind MAC' : 'Bind MAC';
            lock.title = result.mac || 'Lock to the active PPPoE MAC';
            if(change) document.getElementById('saved-mac').textContent = result.mac || '—';
        } catch(error) {
            action = '';
            lock.textContent = 'Retry MAC';
            lock.title = error.message;
            if(change) alert(error.message);
        } finally {
            lock.disabled = false;
        }
    }
    lock.onclick = () => {
        if(!action || confirm(lock.textContent+' for this PPPoE account?')) syncMac(action);
    };
    syncMac('');
})();
</script>
