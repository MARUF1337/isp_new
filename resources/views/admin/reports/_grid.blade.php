<script>
(() => {
    const rows = @js($rows), columns = @js($columns), page = @js($page);
    const el = id => document.getElementById(id);
    const table = el('billing-grid'), body = table.tBodies[0], foot = table.tFoot;
    const size = el('report-size'), search = el('report-search'), pop = el('report-pop');
    const server = page === 'server-online', clients = page.endsWith('-clients');
    const groups = new Map(), expanded = new Set();
    const colors = ['#58a2ff','#40d79e','#ff7880','#ffc656','#aba2ff','#eee','#eee','#58dafa','#ff88b9'];
    const collator = new Intl.Collator('en',{numeric:true,sensitivity:'base'});
    let current=1, sort=-1, direction=1, visible=[];
    const matches = (v,q) => String(v??'').toLowerCase().includes(q.trim().toLowerCase());
    function button(parent,label,click) {
        const b = document.createElement('button');
        b.textContent=label;
        b.onclick=click;
        parent.append(b);
        return b;
    }
    function serverRow(row) {
        const result = groups.get(row);
        if (!result) return row;
        const list = result.groups.filter(g=>matches(g[0],pop.value));
        if (pop.value && !list.length) return null;
        const counts = [1,2,3,4,5].map(i=>!result.available && [3,4].includes(i) ? null : list.reduce((s,g)=>s+g[i],0));
        return [row[0],...counts,row[6]];
    }
    function addRow(row,index,child=false) {
        const tr = body.insertRow();
        tr.insertCell().textContent = child?'↳':index+1;
        row.forEach((value,i)=>{
            const td=tr.insertCell();
            if(columns[i]==='Actions'){
                const a=document.createElement('a');
                a.href=value;
                a.textContent='View ↗';
                td.append(a);
            } else if(server && i===6){
                if(child) return;
                button(td,expanded.has(value)?'▴ Hide':'▾ View',()=>{
                    expanded.has(value)?expanded.delete(value):expanded.add(value);
                    render();
                });
            } else {
                td.textContent=value??'—';
                if(clients && i>0){
                    const badge=document.createElement('span');
                    badge.textContent=value;
                    badge.className='badge';
                    badge.style.color=colors[i-1];
                    td.replaceChildren(badge);
                }
                if(server) td.style.color=['#edf3f8','#5ba7ff','#4bddab','#54ddf4','#abbac9','#ff757f'][i];
                if(columns[i]==='Status') td.style.color=['paid','done'].includes(String(value).toLowerCase())?'#4bddab':'#ffc656';
            }
        });
    }
    function render(print=false) {
        visible = (server?rows.map(serverRow).filter(Boolean):rows.slice())
            .filter(row=>row.some((v,i)=> !['Actions','POP Wise'].includes(columns[i]) && matches(v,search.value)));
        if(sort>=0) visible.sort((a,b)=>{
            const x=a[sort],y=b[sort];
            return direction*(Number.isFinite(+x)&&Number.isFinite(+y)?x-y:collator.compare(x,y));
        });
        const limit=Number(size.value), n=visible.length, pages=Math.max(1,Math.ceil(n/limit));
        current=Math.min(current,pages);
        const start=print?0:(current-1)*limit, end=print?n:Math.min(n,start+limit);
        body.replaceChildren();
        foot.replaceChildren();
        for(let i=start;i<end;i++){
            const row=visible[i];
            addRow(row,i);
            if(server && expanded.has(row[6])){
                const item=groups.get(rows.find(r=>r[6]===row[6]));
                for(const g of item?.groups??[]){
                    if(matches(g[0],pop.value)) addRow([g[0],g[1],g[2],item.available?g[3]:null,item.available?g[4]:null,g[5],null],i,true);
                }
            }
        }
        if(!n){
            const empty=body.insertRow().insertCell();
            empty.colSpan=columns.length+1;
            empty.textContent='No matching records';
        }
        if(clients||server){
            const tr=foot.insertRow(), label=tr.insertCell();
            label.colSpan=2;
            label.textContent='Grand Total ('+n+')';
            for(let i=1;i<columns.length;i++){
                tr.insertCell().textContent=columns[i]==='POP Wise'?'':visible.some(r=>r[i]==null)?'—':visible.reduce((s,r)=>s+r[i],0);
            }
        }
        el('report-count').textContent='Showing '+(n?start+1:0)+' to '+end+' of '+n+' entries';
        const nav=document.querySelector('.br .pages');
        nav.replaceChildren();
        const go = p=>{ current=p; render(); };
        button(nav,'‹',()=>go(current-1)).disabled=current===1;
        let prev=0;
        for(let p=1;p<=pages;p++){
            if(p!==1 && p!==pages && Math.abs(p-current)>2) continue;
            if(prev && p-prev>1) nav.append(' … ');
            button(nav,p,()=>go(p)).classList.toggle('current',p===current);
            prev=p;
        }
        button(nav,'›',()=>go(current+1)).disabled=current===pages;
    }
    for(const th of table.tHead.querySelectorAll('th')){
        th.onclick=()=>{
            const key=Number(th.dataset.key);
            direction=key===sort?-direction:1;
            sort=key;
            current=1;
            table.tHead.querySelectorAll('span').forEach(s=>s.textContent='⇅');
            if(th.firstElementChild) th.firstElementChild.textContent=direction===1?'↑':'↓';
            render();
        };
        th.onkeydown=e=>{if(e.key==='Enter') th.click()};
    }
    for(const input of [size,search,pop].filter(Boolean)) input.oninput=()=>{current=1;render()};
    const data = ()=>[columns,...visible].map(row=>row.filter((_,i)=>!['Actions','POP Wise'].includes(columns[i]))
        .map(v=>String(v??'').replace(/^[\s]*[=+@-]/, m=>"'"+m)));
    el('copy-data').onclick=async function(){
        const text=data().map(row=>row.join('\t')).join('\n');
        try { await navigator.clipboard.writeText(text); }
        catch {
            const field=document.createElement('textarea');
            field.value=text;
            document.body.append(field);
            field.select();
            const copied=document.execCommand('copy');
            field.remove();
            if(!copied) return alert('Copy unavailable. Use Export CSV.');
        }
        this.textContent='Copied';
        setTimeout(()=>this.textContent='Copy',1300);
    };
    el('export-data').onclick=()=>{
        const csv=data().map(row=>row.map(v=>'"'+v.replaceAll('"','""')+'"').join(',')).join('\r\n');
        const a=document.createElement('a');
        a.href=URL.createObjectURL(new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'}));
        a.download=page+'.csv';
        a.click();
        setTimeout(()=>URL.revokeObjectURL(a.href),2000);
    };
    if(el('report-pdf')) el('report-pdf').onclick=()=>{
        const url=new URL(location.href);
        url.searchParams.set('pdf','1');
        url.searchParams.set('search',search.value);
        location.assign(url);
    };
    window.addEventListener('beforeprint',()=>render(true));
    window.addEventListener('afterprint',()=>render());
    render();
    if(server){
        const reload=el('reload-all');
        reload.onclick=async()=>{
            reload.disabled=true;
            groups.clear();
            const meter=el('load-meter');
            meter.max=rows.length||1;
            meter.value=0;
            let failed=0;
            el('load-status').textContent='Loading servers…';
            for(const row of rows){
                try {
                    const res=await fetch(row[6],{headers:{Accept:'application/json'},cache:'no-store'});
                    if(!res.ok) throw Error();
                    const item=await res.json();
                    groups.set(row,item);
                    if(!item.available) failed++;
                } catch {failed++}
                meter.value++;
                render();
            }
            el('load-status').textContent=rows.length+' server(s) checked'+(failed?' · '+failed+' unavailable (—)':'');
            reload.disabled=false;
        };
        reload.click();
    }
})();
</script>
