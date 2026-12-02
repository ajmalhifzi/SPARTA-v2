import '../css/text-review.css';
import undoIcon from '../../node_modules/@tabler/icons/icons/outline/arrow-back-up.svg?raw';
import redoIcon from '../../node_modules/@tabler/icons/icons/outline/arrow-forward-up.svg?raw';

function button(label, action) {
    const element = document.createElement('button');
    element.type = 'button';
    element.textContent = label;
    element.addEventListener('click', action);
    return element;
}

function setup(root) {
    const options = JSON.parse(root.dataset.review);
    const box = root.querySelector('textarea');
    const form = box.form;
    let notes = options.notes;
    let revision = options.revision;
    let previous = box.value;
    let selection = null;
    let active = null;
    let busy = false;
    const past = [], future = [];
    const state = document.createElement('input');
    state.type = 'hidden';
    state.name = 'review_state[' + options.key + ']';
    if (!options.reviewer) root.append(state);
    if (options.oldState && !options.reviewer) {
        try {
            const old = JSON.parse(options.oldState);
            if (old.revision === revision) notes = notes.flatMap(n => {
                const start = old.positions[n.id];
                return Number.isInteger(start) && box.value.slice(start,start+n.quote.length) === n.quote ? [{...n,start}] : [];
            });
        } catch { /* Keep the saved notes when there is no usable draft state. */ }
    }

    const tools = document.createElement('div');
    tools.className = 'review-tools no-print';
    const surface = document.createElement('div');
    surface.className = 'review-surface';
    box.before(tools,surface);
    const mirror = document.createElement('div');
    mirror.className = 'review-mirror';
    mirror.setAttribute('aria-hidden','true');
    const panel = document.createElement('div');
    panel.className = 'review-panel';
    panel.hidden = true;
    surface.append(mirror,box,panel);
    const message = document.createElement('div');
    message.className = 'review-message';
    message.setAttribute('role','status');
    surface.after(message);

    const snapshot = () => ({text:box.value,notes:structuredClone(notes),start:box.selectionStart,end:box.selectionEnd});
    function close() { active=null; panel.hidden=true; panel.replaceChildren(); }
    function position() {
        if (!active) return;
        const mark = [...mirror.querySelectorAll('mark')].find(item => item.dataset.id===active.id);
        if (!mark) return;
        const anchor = mark.getClientRects()[0], bounds = surface.getBoundingClientRect();
        if (!anchor) return;
        panel.style.left = Math.max(0,Math.min(anchor.left-bounds.left, surface.clientWidth-panel.offsetWidth))+'px';
        panel.style.top = Math.max(-panel.offsetHeight,Math.min(box.clientHeight,anchor.top-bounds.top)-panel.offsetHeight-6)+'px';
    }
    function geometry() {
        const css=getComputedStyle(box);
        for (const key of ['fontFamily','fontSize','fontWeight','fontStyle','lineHeight','letterSpacing','padding','textAlign','tabSize','wordSpacing','direction']) mirror.style[key]=css[key];
        Object.assign(mirror.style,{left:box.clientLeft+'px',top:box.clientTop+'px',width:box.clientWidth+'px',height:box.clientHeight+'px'});
        mirror.scrollTop=box.scrollTop;
        mirror.scrollLeft=box.scrollLeft;
        position();
    }
    function draw() {
        mirror.replaceChildren();
        const ranges=[...notes];
        if(active && !ranges.some(n=>n.id===active.id)) ranges.push(active);
        let offset=0;
        for (const n of ranges.sort((a,b)=>a.start-b.start)) {
            mirror.append(box.value.slice(offset,n.start));
            const mark=document.createElement('mark');
            mark.dataset.id=n.id; mark.textContent=n.quote;
            mirror.append(mark); offset=n.start+n.quote.length;
        }
        mirror.append(box.value.slice(offset)+'\u200b');
        state.value=JSON.stringify({revision,positions:Object.fromEntries(notes.map(n=>[n.id,n.start]))});
        undo.disabled=busy || !past.length; redo.disabled=busy || !future.length;
        next.disabled=busy || !notes.length;
        geometry();
    }

    async function persist(nextNotes) {
        busy=true; draw();
        try {
            const response=await fetch(options.url,{method:'PUT',headers:{
                'Content-Type':'application/json',Accept:'application/json',
                'X-CSRF-TOKEN':form.elements._token.value
            },body:JSON.stringify({revision,notes:nextNotes})});
            if(!response.ok) throw new Error(response.status===409?'Teks atau ulasan berubah. Muat semula halaman.':'Ulasan belum disimpan. Cuba lagi.');
            const data=await response.json(); revision=data.revision; notes=data.notes;
            message.textContent='Ulasan disimpan.';
            return true;
        } catch(error) { message.textContent=error.message; return false; }
        finally { busy=false; draw(); }
    }
    async function history(from,to) {
        if (!from.length || busy) return;
        const current=snapshot(), target=from.at(-1);
        if(options.reviewer && !(await persist(target.notes))) return;
        from.pop(); to.push(current); close(); notes=target.notes;
        if(!options.reviewer) {
            box.value=previous=target.text;
            box.setSelectionRange(target.start,target.end);
            restoring=true; box.dispatchEvent(new Event('input',{bubbles:true})); restoring=false;
        }
        box.focus(); draw();
    }
    const undo=button('Buat asal',()=>history(past,future)), redo=button('Buat semula',()=>history(future,past));
    for (const [control, icon] of [[undo, undoIcon], [redo, redoIcon]]) {
        control.setAttribute('aria-label', control.textContent);
        control.title = control.textContent;
        control.classList.add('review-history-button');
        control.innerHTML = icon;
        control.firstElementChild.setAttribute('aria-hidden', 'true');
        control.firstElementChild.setAttribute('focusable', 'false');
    }
    const next=button('Lihat ulasan',()=>{
        const n=notes[(notes.findIndex(n=>n.id===active?.id)+1)%notes.length];
        if(n) { box.focus(); box.setSelectionRange(n.start,n.start+n.quote.length); open(n); }
    });
    tools.append(undo,redo,next);
    const hint=document.createElement('small');
    hint.textContent=options.reviewer?'Pilih teks untuk memberi ulasan.':'Pilih teks merah untuk membaca ulasan.';
    tools.append(hint);
    function open(note) {
        if(busy || (active?.id===note.id && !panel.hidden)) return;
        active=note; panel.replaceChildren(); panel.hidden=false;
        const label=document.createElement('label'), input=document.createElement('textarea');
        input.id=box.id+'-comment'; label.htmlFor=input.id; label.textContent='Ulasan penyelia';
        input.value=note.comment; input.readOnly=!options.reviewer; input.maxLength=4000;
        input.addEventListener('input',e=>e.stopPropagation());
        input.addEventListener('keydown',e=>{if(e.key==='Enter' && !e.shiftKey) e.stopPropagation();});
        const actions=document.createElement('footer');
        if(options.reviewer) {
            const save=button('Simpan ulasan',async()=>{
                if(busy) return;
                const comment=input.value.trim();
                if(!comment) { input.focus();return; }
                const before=snapshot();
                if(await persist([...notes.filter(n=>n.id!==note.id),{...note,comment}])) {
                    past.push(before); future.length=0; close(); draw(); box.focus();
                }
            });
            actions.append(save);
        } else actions.append(button('Salin',async()=>{
            input.focus();input.select();
            try { await navigator.clipboard.writeText(input.value); message.textContent='Ulasan disalin.'; }
            catch { message.textContent='Tekan Ctrl+C untuk menyalin ulasan.'; }
        }));
        actions.append(button('Tutup',()=>{close();draw();box.focus();}));
        panel.append(label,input,actions); draw();
        if(options.reviewer) input.focus({preventScroll:true});
    }
    function select() {
        if(busy) return;
        let start=box.selectionStart,end=box.selectionEnd;
        const found=notes.find(n=>start===end ? start>=n.start && start<n.start+n.quote.length : start<n.start+n.quote.length && end>n.start);
        if(found) return open(found);
        close();
        if(options.reviewer && end>start) {
            const raw=box.value.slice(start,end),quote=raw.trim();
            if(quote) open({id:crypto.randomUUID(),start:start+raw.indexOf(quote),quote,comment:''});
        }
        draw();
    }
    box.addEventListener('pointerup',()=>setTimeout(select,0));
    box.addEventListener('keyup',e=>{if(e.key==='Shift' || (e.key.startsWith('Arrow')&&!e.shiftKey)) select();});
    root.addEventListener('keydown',e=>{
        if(e.key==='Escape') {close();draw();box.focus();}
        if(e.target===box && (e.ctrlKey||e.metaKey) && ['z','y'].includes(e.key.toLowerCase())) {
            e.preventDefault();
            if(e.shiftKey || e.key.toLowerCase()==='y') history(future,past); else history(past,future);
        }
    });
    let restoring=false;
    box.addEventListener('beforeinput',()=>{selection=snapshot();});
    box.addEventListener('input',()=>{
        if(restoring || options.reviewer) return;
        const after=box.value, before=previous;
        const old=selection ?? {...snapshot(),text:before};
        past.push(old); if(past.length>150) past.shift(); future.length=0;
        const delta=after.length-before.length;
        let start=Math.min(old.start,box.selectionStart), end=Math.max(old.end,box.selectionStart-delta);
        if(!selection || before.slice(0,start)!==after.slice(0,start) || before.slice(end)!==after.slice(end+delta)) {
            start=0; while(start<before.length && start<after.length && before[start]===after[start]) start++;
            end=before.length; while(end>start && end+delta>start && before[end-1]===after[end+delta-1]) end--;
        }
        notes=notes.flatMap(n=>n.start>=end?[{...n,start:n.start+delta}]:n.start+n.quote.length<=start?[n]:[]);
        previous=after; selection=null; close();draw();
    });
    box.addEventListener('scroll',geometry);
    new ResizeObserver(geometry).observe(box);
    document.fonts.ready.then(geometry);
    draw();
}
document.querySelectorAll('[data-review]').forEach(setup);

