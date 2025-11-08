
function qs(s,ctx){return (ctx||document).querySelector(s)}
function qsa(s,ctx){return Array.from((ctx||document).querySelectorAll(s))}
async function postJSON(url, payload){
  const res = await fetch(url, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload), credentials:'same-origin'});
  return await res.json();
}
async function postForm(url, fd){
  const res = await fetch(url, {method:'POST', body: fd, credentials:'same-origin'});
  const ct = res.headers.get('content-type')||'';
  return ct.includes('application/json') ? await res.json() : await res.text();
}

/* Accordion behavior for admin sections/questions */
document.addEventListener('click', (e)=>{
  if(e.target.matches('[data-accordion]')){
    const id = e.target.dataset.accordion;
    qsa('[data-accordion-panel]').forEach(p=>{
      p.style.display = (p.id===id && p.style.display!=='block')?'block':'none';
    })
  }
});

/* Reorder using up/down buttons (fallback when drag not available) */
document.addEventListener('click', async (e)=>{
  if(e.target.matches('[data-reorder]')){
    const btn = e.target;
    const type = btn.dataset.type; // sections or questions
    const dir = btn.dataset.dir;   // up or down
    const id  = parseInt(btn.dataset.id,10);
    const token = btn.dataset.csrf;
    const payload = { id, dir, _csrf: token };
    const route = type==='sections' ? '?route=admin_sections_reorder' : '?route=admin_questions_reorder';
    const out = await postForm(route, Object.entries(payload).reduce((fd,[k,v])=>{fd.append(k,v); return fd;}, new FormData()));
    if(out && out.ok) location.reload();
  }
});

/* Save section via AJAX with weight validation */
document.addEventListener('submit', async (e)=>{
  if(e.target.matches('[data-ajax-section]')){
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const out = await postForm(form.action, fd);
    if(out.ok){ location.reload(); }
    else {
      alert(out.error || 'Save failed');
      if(out.fields){ for(const f of out.fields){ const el = qs(`[name="${f}"]`, form); if(el){ el.style.borderColor = '#dc2626'; } } }
    }
  }
});

/* Import JSON file auto-submit */
document.addEventListener('change', async (e)=>{
  if(e.target.matches('[data-json-import]')){
    const input = e.target;
    const form = input.closest('form');
    if(input.files.length){
      form.submit();
    }
  }
});

/* Playlist ingest */
document.addEventListener('click', async (e)=>{
  if(e.target.matches('[data-ingest]')){
    const btn = e.target;
    const fd = new FormData();
    fd.append('_csrf', btn.dataset.csrf);
    fd.append('chapter_id', btn.dataset.chapterId);
    fd.append('playlist_id', qs('[name=ingest_playlist_id]').value.trim());
    const out = await postForm('?route=admin_ingest_playlist', fd);
    if(out.ok){ alert('Playlist ingested: '+out.count+' videos'); location.reload(); }
    else { alert(out.error || 'Ingest failed'); }
  }
});

/* Refresh metadata */
document.addEventListener('click', async (e)=>{
  if(e.target.matches('[data-refresh-meta]')){
    const btn = e.target;
    btn.disabled = true; btn.textContent='Refreshing...';
    const fd = new FormData();
    fd.append('_csrf', btn.dataset.csrf);
    fd.append('course_id', btn.dataset.courseId);
    const out = await postForm('?route=admin_refresh_metadata', fd);
    btn.disabled = false; btn.textContent='Refresh Metadata';
    if(out.ok){ alert('Metadata refreshed'); location.reload(); }
    else { alert(out.error || 'Refresh failed'); }
  }
});
