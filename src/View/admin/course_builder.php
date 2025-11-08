<?php use Core\Helpers as H; ?>
<h2><?= $course ? 'Edit Course' : 'Create Course' ?></h2>

<form id="courseBuilderForm" method="post">
  <?= H::csrfField() ?>

  <div class="card">
    <div class="row">
      <div>
        <label>Title</label>
        <input class="input" name="title" id="c_title" value="<?= H::h($course['title'] ?? '') ?>">
      </div>
      <div style="max-width:160px;">
        <label>Publish</label>
        <input type="checkbox" name="is_published" <?= !empty($course['is_published'])?'checked':'' ?>>
      </div>
    </div>

    <div class="row">
      <div>
        <label>Hero image URL</label>
        <input class="input" name="hero_image_url" id="c_hero" value="<?= H::h($course['hero_image_url'] ?? '') ?>">
      </div>
    </div>

    <div>
      <label>Description</label>
      <textarea class="input" name="description" rows="2"><?= H::h($course['description'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="card">
    <div class="row" style="justify-content:space-between; align-items:center;">
      <h3 style="margin:0;">Recommended Channels</h3>
      <button type="button" class="btn btn-blue small" data-action="add-channel">+ Channel</button>
    </div>
    <div id="channelsWrap"></div>
  </div>

  <div class="card">
    <div class="row" style="justify-content:space-between; align-items:center;">
      <h3 style="margin:0;">Recommended Playlists</h3>
      <button type="button" class="btn btn-blue small" data-action="add-playlist">+ Playlist</button>
    </div>
    <div id="playlistsWrap"></div>
  </div>

  <div class="card">
    <div class="row" style="justify-content:space-between; align-items:center;">
      <h3 style="margin:0;">Chapters</h3>
    </div>

    <div id="chaptersWrap" class="chapters-sortable"></div>

    <div style="margin-top:10px;">
      <button type="button" class="btn btn-green" data-action="add-chapter">+ Add Chapter</button>
    </div>

    <div class="muted" style="margin-top:8px;">Tip, paste a YouTube URL or just the video ID.</div>
  </div>

  <input type="hidden" name="payload" id="payload">
  <div class="row" style="justify-content:flex-end; gap:8px;">
    <a class="btn btn-gray" href="?route=admin_courses">Cancel</a>
    <button type="submit" class="btn btn-blue">Save Course</button>
  </div>
</form>

<script>
let cstate = <?= json_encode($init ?? ['channels'=>[],'playlists'=>[],'chapters'=>[]], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?>;

// helpers
function el(tag, attrs={}, children=[]){
  const e=document.createElement(tag);
  for(const [k,v] of Object.entries(attrs)){
    if(k==='class') e.className=v;
    else if(k==='html') e.innerHTML=v;
    else e.setAttribute(k,v);
  }
  for(const c of [].concat(children)) e.append(c && c.nodeType ? c : document.createTextNode(c));
  return e;
}
function parseYoutubeId(input){
  if(!input) return '';
  try{
    const u=new URL(input);
    if(u.hostname.includes('youtu.be')) return u.pathname.replace('/','');
    if(u.searchParams.get('v')) return u.searchParams.get('v');
    const parts=input.split('/'); return parts[parts.length-1];
  }catch(e){ return input; }
}

// row builders
function channelRow(ch, i){
  const row=el('div',{class:'row channel-row', 'data-index':i});
  const inp=el('input',{class:'input', placeholder:'Channel URL or ID', value:ch.channel_id||''});
  inp.addEventListener('input',()=>{ ch.channel_id=inp.value; });
  row.append(el('div',{},[el('label',{},['Channel']), inp]));
  row.append(el('div',{style:'max-width:120px; align-self:flex-end;'},[
    el('button',{type:'button',class:'btn btn-red small', 'data-action':'remove-channel', 'data-index':i},['Remove'])
  ]));
  return row;
}
function playlistRow(pl, i){
  const row=el('div',{class:'row playlist-row', 'data-index':i});
  const inp=el('input',{class:'input', placeholder:'Playlist URL or ID', value:pl.playlist_id||''});
  inp.addEventListener('input',()=>{ pl.playlist_id=inp.value; });
  row.append(el('div',{},[el('label',{},['Playlist']), inp]));
  row.append(el('div',{style:'max-width:120px; align-self:flex-end;'},[
    el('button',{type:'button',class:'btn btn-red small', 'data-action':'remove-playlist', 'data-index':i},['Remove'])
  ]));
  return row;
}
function videoRow(chIdx, v, vi){
  const row=el('div',{class:'row video-row', 'data-ch-index':chIdx, 'data-vid-index':vi, style:'align-items:flex-end;'});
  const inp=el('input',{class:'input', placeholder:'YouTube URL or ID', value:v.youtube_video_id||''});
  inp.addEventListener('input',()=>{ v.youtube_video_id = parseYoutubeId(inp.value); });
  row.append(el('div',{},[el('label',{},['Video']), inp]));
  row.append(el('div',{style:'max-width:120px; align-self:flex-end;'},[
    el('button',{type:'button',class:'btn btn-red small', 'data-action':'remove-video', 'data-ch-index':chIdx, 'data-vid-index':vi},['Remove'])
  ]));
  return row;
}
function chapterCard(ch, i){
  ch.videos = ch.videos || [];
  const box = el('div',{class:'card chapter-card', draggable:'true', 'data-index':i});

  // header
  const header = el('div',{class:'row',style:'justify-content:space-between; align-items:center;'});
  const left   = el('div',{class:'row',style:'gap:8px; align-items:center;'});
  const handle = el('span',{class:'drag-handle',style:'cursor:grab; font-size:18px;'},['⋮⋮']);
  const title  = el('input',{class:'input', placeholder:'Chapter title', value:ch.title||''});
  title.addEventListener('input',()=>{ ch.title=title.value; });
  left.append(handle, title);
  const right = el('div',{},[
    el('button',{type:'button',class:'btn btn-red small', 'data-action':'remove-chapter', 'data-index':i},['Remove'])
  ]);
  header.append(left,right);
  box.append(header);

  // body
  const body = el('div',{}); box.append(body);
  const desc = el('textarea',{class:'input', placeholder:'Reading or notes (HTML allowed)', rows:'2'});
  desc.value = ch.reading_html||'';
  desc.addEventListener('input',()=>{ ch.reading_html = desc.value; });
  body.append(desc);

  const vWrap = el('div',{'data-role':'video-wrap', 'data-chapter-index':i});
  body.append(vWrap);
  ch.videos.forEach((v,vi)=> vWrap.append(videoRow(i,v,vi)));

  const addV = el('button',{
    type:'button', class:'btn btn-blue small',
    'data-action':'add-video', 'data-chapter-index':i
  },['+ Video']);
  body.append(addV);

  return box;
}

// render
function renderAll(){
  // channels
  const chnWrap = document.getElementById('channelsWrap'); chnWrap.innerHTML='';
  cstate.channels.forEach((c,i)=> chnWrap.append(channelRow(c,i)));
  // playlists
  const plWrap = document.getElementById('playlistsWrap'); plWrap.innerHTML='';
  cstate.playlists.forEach((p,i)=> plWrap.append(playlistRow(p,i)));
  // chapters
  const wrap = document.getElementById('chaptersWrap'); wrap.innerHTML='';
  cstate.chapters.forEach((c,i)=> wrap.append(chapterCard(c,i)));

  enableDragAndDrop();
}

// drag and drop for chapters
function enableDragAndDrop(){
  const wrap = document.getElementById('chaptersWrap');
  const cards = Array.from(wrap.querySelectorAll('.chapter-card'));
  cards.forEach(card=>{
    card.addEventListener('dragstart', e=>{
      e.dataTransfer.setData('text/plain', card.getAttribute('data-index'));
      card.style.opacity = '0.5';
    });
    card.addEventListener('dragend', ()=>{ card.style.opacity = '1'; });
    card.addEventListener('dragover', e=>{ e.preventDefault(); });
    card.addEventListener('drop', e=>{
      e.preventDefault();
      const from = parseInt(e.dataTransfer.getData('text/plain'),10);
      const to = parseInt(card.getAttribute('data-index'),10);
      if(Number.isInteger(from) && Number.isInteger(to) && from !== to){
        const [moved] = cstate.chapters.splice(from,1);
        cstate.chapters.splice(to,0,moved);
        cstate.chapters.forEach((c,idx)=> c.position = idx+1);
        renderAll();
      }
    });
  });
  Array.from(wrap.children).forEach((el,idx)=> el.setAttribute('data-index', idx));
}

// EVENT DELEGATION: all add/remove buttons handled here
document.addEventListener('click', function(e){
  const t = e.target.closest('button');
  if(!t || !t.dataset.action) return;
  const act = t.dataset.action;

  if(act === 'add-channel'){
    cstate.channels.push({channel_id:''}); renderAll(); return;
  }
  if(act === 'remove-channel'){
    const i = parseInt(t.dataset.index,10);
    if(Number.isInteger(i)){ cstate.channels.splice(i,1); renderAll(); }
    return;
  }

  if(act === 'add-playlist'){
    cstate.playlists.push({playlist_id:''}); renderAll(); return;
  }
  if(act === 'remove-playlist'){
    const i = parseInt(t.dataset.index,10);
    if(Number.isInteger(i)){ cstate.playlists.splice(i,1); renderAll(); }
    return;
  }

  if(act === 'add-chapter'){
    cstate.chapters.push({title:'', position:(cstate.chapters.length+1), reading_html:'', videos:[]});
    renderAll();
    const cards = document.querySelectorAll('.chapter-card');
    if(cards.length) cards[cards.length-1].scrollIntoView({behavior:'smooth', block:'center'});
    return;
  }
  if(act === 'remove-chapter'){
    const i = parseInt(t.dataset.index,10);
    if(Number.isInteger(i)){ cstate.chapters.splice(i,1); renderAll(); }
    return;
  }

  if(act === 'add-video'){
    const chIdx = parseInt(t.dataset.chapterIndex,10);
    if(Number.isInteger(chIdx)){
      cstate.chapters[chIdx].videos = cstate.chapters[chIdx].videos || [];
      cstate.chapters[chIdx].videos.push({youtube_video_id:''});
      renderAll();
      const wrap = document.querySelector('[data-role="video-wrap"][data-chapter-index="'+chIdx+'"]');
      if(wrap){
        const last = wrap.querySelector('input.input:last-of-type');
        if(last) last.focus();
      }
    }
    return;
  }
  if(act === 'remove-video'){
    const chIdx = parseInt(t.dataset.chIndex,10);
    const vi    = parseInt(t.dataset.vidIndex,10);
    if(Number.isInteger(chIdx) && Number.isInteger(vi)){
      cstate.chapters[chIdx].videos.splice(vi,1);
      renderAll();
    }
    return;
  }
});

// submit payload
document.getElementById('courseBuilderForm').addEventListener('submit', ()=>{
  cstate.chapters.forEach((c,i)=> c.position = i+1);
  document.getElementById('payload').value = JSON.stringify(cstate);
});

// initial render
renderAll();
</script>

<style>
/* buttons */
.btn { padding:8px 12px; border:1px solid #e5e7eb; border-radius:8px; cursor:pointer; background:#fff; }
.btn.small { padding:4px 8px; font-size:12px }
.btn-blue { background:#2563eb; color:#fff; border-color:#1d4ed8; }
.btn-green { background:#16a34a; color:#fff; border-color:#15803d; }
.btn-red { background:#dc2626; color:#fff; border-color:#b91c1c; }
.btn-gray { background:#6b7280; color:#fff; border-color:#4b5563; }

/* layout */
.row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start; }
.card { padding:12px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:12px; background:#fff; }
.input { width:100%; }
.drag-handle { user-select:none }
.chapter-card { margin-bottom:10px; }
.muted { color:#6b7280; font-size:12px; }
</style>
