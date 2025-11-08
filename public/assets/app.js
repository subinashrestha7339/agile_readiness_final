// ---------- helpers ----------
async function postForm(url, data){
  const res = await fetch(url, { method:'POST', body: data, credentials:'same-origin' });
  const ct = res.headers.get('content-type') || '';
  if(ct.includes('application/json')) return await res.json();
  return await res.text();
}
function $(sel, ctx){ return (ctx||document).querySelector(sel) }
function $all(sel, ctx){ return Array.from((ctx||document).querySelectorAll(sel)) }

// ---------- widen the “Your Attempts” card aggressively ----------
function widenAttemptsCard(){
  // Flex rows
  $all('.row').forEach(row=>{
    const cards = $all(':scope > .card', row);
    if(cards.length === 3){
      const mid = cards[1];
      const looksLikeAttempts =
        /your\s*attempts/i.test((mid.querySelector('h1,h2,h3,h4')?.textContent || '')) ||
        /attempts/i.test((mid.querySelector('table thead')?.textContent || ''));
      if(looksLikeAttempts){
        row.classList.add('wide-mid-row');
        mid.classList.add('attempts-card');
        cards[0].style.flex = '1 1 0';
        mid.style.flex      = '3 1 0';
        cards[2].style.flex = '1.2 1 0';
      }
    }
  });

  // Grid rows
  $all('.grid').forEach(gr=>{
    const cards = $all(':scope > .card', gr);
    if(cards.length === 3){
      const mid = cards[1];
      const looksLikeAttempts =
        /your\s*attempts/i.test((mid.querySelector('h1,h2,h3,h4')?.textContent || '')) ||
        /attempts/i.test((mid.querySelector('table thead')?.textContent || ''));
      if(looksLikeAttempts){
        gr.classList.add('wide-mid-grid');
        mid.classList.add('attempts-card');
      }
    }
  });
}

// ---------- enhance Courses list ----------
function enhanceCoursesList(){
  $all('.card').forEach(card=>{
    const heading = card.querySelector('h1,h2,h3,h4');
    if(!heading) return;
    if(/courses/i.test(heading.textContent || '')){
      const ul = card.querySelector('ul,ol');
      if(!ul) return;
      ul.classList.add('courses-grid');
      ul.style.listStyle = 'none';
      const pills = [];
      $all('li', ul).forEach((li,i)=>{
        const a = li.querySelector('a');
        if(a){
          a.classList.add('course-pill', `p${(i%6)+1}`);
          if(!a.querySelector('.title')){
            const txt = a.textContent.trim();
            a.textContent = '';
            const span = document.createElement('span');
            span.className = 'title';
            span.textContent = txt;
            a.appendChild(span);
          }
          pills.push(a);
        }
      });
    }
  });
}

// ---------- enhance Chapters list (on course page) ----------
function enhanceChaptersList(){
  $all('.card').forEach(card=>{
    const heading = card.querySelector('h1,h2,h3,h4');
    if(!heading) return;
    if(/chapters/i.test(heading.textContent || '')){
      const ul = card.querySelector('ul,ol');
      if(!ul) return;
      ul.classList.add('chapters-grid');
      ul.style.listStyle = 'none';
      $all('li', ul).forEach((li,i)=>{
        const a = li.querySelector('a') || li.querySelector('button, .btn');
        if(a){
          a.classList.add('chapter-pill', `p${(i%6)+1}`);
          if(a.tagName === 'A' && !a.querySelector('.title')){
            const txt = a.textContent.trim();
            a.textContent = '';
            const span = document.createElement('span');
            span.className = 'title';
            span.textContent = txt;
            a.appendChild(span);
          }
          li.style.listStyle = 'none';
        }
      });
    }
  });
}

// ---------- Available Tests: make list card-like & soften buttons ----------
function enhanceTestsList(){
  $all('.card').forEach(card=>{
    const heading = card.querySelector('h1,h2,h3,h4');
    if(!heading) return;
    if(/available\s*tests/i.test(heading.textContent || '')){
      card.classList.add('tests-card');
    }
  });

  // soften Start/Continue everywhere
  softenPrimaryButtons();
}

function softenPrimaryButtons(){
  $all('a,button').forEach(el=>{
    const text = (el.textContent || '').trim().toLowerCase();
    if(text === 'start' || text === 'continue'){
      el.classList.add('btn', 'btn-primary-soft');
      if(el.classList.contains('link')) el.classList.remove('link');
    }
  });
}

// ---------- colorize Actions buttons & add delete confirmation ----------
function styleActionButtons(){
  $all('.cell-actions a, .cell-actions button').forEach(el=>{
    const text = (el.textContent || '').trim().toLowerCase();

    el.classList.add('btn', 'small');
    if(el.classList.contains('link')) el.classList.remove('link');

    if (text.includes('delete') || text === 'remove') {
      el.classList.add('btn-delete');
      el.dataset.confirm = el.dataset.confirm || 'Are you sure you want to delete this attempt? This cannot be undone.';
    } else if (text.includes('ask')) {
      el.classList.add('btn-ask');
    } else if (text.includes('view') || text.includes('result')) {
      el.classList.add('btn-view');
    }
  });

  // Global confirm
  document.addEventListener('click', (e)=>{
    const el = e.target.closest('[data-confirm], .btn-delete');
    if(el){
      const msg = el.dataset.confirm || 'Are you sure?';
      if(!confirm(msg)){
        e.preventDefault();
        e.stopPropagation();
      }
    }
  }, { capture:true });
}

// ---------- ensure Actions cells wrap ----------
function ensureActionsCellsWrap(){
  $all('table').forEach(t=>{
    const headers = $all('thead th', t).map(th => (th.textContent||'').trim().toLowerCase());
    const idx = headers.findIndex(h => h === 'actions' || h === 'action');
    if(idx !== -1){
      $all('tbody tr', t).forEach(tr=>{
        const td = tr.children[idx];
        if(td && !td.classList.contains('cell-actions')){
          td.classList.add('cell-actions');
        }
      });
    }
  });
}

// ---------- Chat send ----------
document.addEventListener('click', async (e)=>{
  if(e.target.matches('[data-chat-send]')){
    const form = e.target.closest('form');
    const fd = new FormData(form);
    const out = await postForm(form.action, fd);
    if(typeof out === 'object' && out.ok){
      location.reload();
    } else {
      alert('Send failed');
    }
  }
});

// ---------- Mark as watched ----------
document.addEventListener('click', async (e)=>{
  if(e.target.matches('[data-mark-watched]')){
    e.preventDefault();
    const btn = e.target;
    const fd = new FormData();
    fd.append('course_id', btn.dataset.courseId);
    fd.append('chapter_id', btn.dataset.chapterId);
    fd.append('video_id', btn.dataset.videoId);
    fd.append('_csrf', btn.dataset.csrf);
    const out = await postForm('?route=learn_mark', fd);
    if(out && out.ok){ btn.innerText='Marked ✓'; btn.disabled=true; }
  }
});

// ---------- boot ----------
document.addEventListener('DOMContentLoaded', ()=>{
  widenAttemptsCard();
  ensureActionsCellsWrap();
  styleActionButtons();

  enhanceCoursesList();
  enhanceChaptersList();
  enhanceTestsList();
});
