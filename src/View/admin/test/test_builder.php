<?php use Core\Helpers as H; ?>
<h2><?= !empty($test) ? 'Edit Test' : 'Create Test' ?></h2>

<form id="testBuilderForm" method="post">
  <?= H::csrfField() ?>

  <div class="card">
    <div class="row">
      <div class="col">
        <label>Title</label>
        <input class="input" name="title" value="<?= H::h($test['title'] ?? '') ?>" required>
      </div>
      <div class="col" style="max-width:160px;">
        <label>Active</label>
        <input type="checkbox" name="is_active" <?= !empty($test['is_active']) ? 'checked' : '' ?>>
      </div>
    </div>
    <div class="row">
      <div class="col">
        <label>Description</label>
        <textarea class="input" name="description" rows="2"><?= H::h($test['description'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="row" style="justify-content:space-between; align-items:center;">
      <h3 style="margin:0;">Sections</h3>
    </div>

    <div id="sectionsWrap"></div>

    <div style="margin-top:10px;">
      <button type="button" class="btn btn-blue" data-action="add-section">+ Add Section</button>
    </div>

    <div class="muted" style="margin-top:8px;">
      Section weights must total 100. Each section’s question weights must also total 100.
    </div>
  </div>

  <input type="hidden" name="payload" id="payload">
  <input type="hidden" name="state_json" id="state_json">
  <div class="row" style="justify-content:flex-end; gap:8px;">
    <a href="?route=admin_tests" class="btn btn-gray">Cancel</a>
    <button type="submit" class="btn btn-blue">Save Test</button>
  </div>
</form>

<script>
let tstate = <?= json_encode($init ?? ['sections'=>[]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;
const TYPES = <?= json_encode(array_map(function($t){ return ['id'=>intval($t['id']), 'slug'=>$t['slug']]; }, $types ?? []), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;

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

function typeLabel(slug){
  if(slug==='likert') return 'Likert scale';
  if(slug==='single_choice') return 'Single choice';
  if(slug==='multi_choice') return 'Multiple choice';
  if(slug==='short_text') return 'Short text';
  if(slug==='long_text') return 'Long text';
  return slug;
}

function typeIdFromSlug(slug){
  const t = TYPES.find(x=>x.slug===slug);
  return t ? t.id : 2;
}

function ensureDefaults(){
  tstate.sections = tstate.sections || [];
  tstate.sections.forEach(s=>{
    s.weight_pct = Number(s.weight_pct || 0);
    s.questions = s.questions || [];
    s.questions.forEach(q=>{
      q.weight_pct = Number(q.weight_pct || 0);
      if(q.type_id==null && q.type_slug) q.type_id = typeIdFromSlug(q.type_slug);
      if(!q.type_slug && q.type_id){
        const m = TYPES.find(x=>x.id===Number(q.type_id));
        q.type_slug = m ? m.slug : 'likert';
      }
      if(!q.type_slug) q.type_slug = 'likert';
      if(q.type_slug==='likert'){
        q.likert_max = Number(q.likert_max || 5);
        q.anchors = Array.isArray(q.anchors) ? q.anchors : [];
        q.anchors_values = Array.isArray(q.anchors_values) ? q.anchors_values.map(x=>Number(x)) : [];
      } else if(q.type_slug==='single_choice' || q.type_slug==='multi_choice'){
        q.options = Array.isArray(q.options) ? q.options.map(o=>({label:o.label||'', value_numeric:Number(o.value_numeric||0)})) : [];
      }
    });
  });
}
ensureDefaults();

function sectionCard(sec, si){
  const card = el('div',{class:'card section-card', draggable:'true', 'data-index':si});

  const header = el('div',{class:'row', style:'justify-content:space-between; align-items:center;'});
  const left   = el('div',{class:'row', style:'gap:8px; align-items:center;'});
  const handle = el('span',{class:'drag-handle', style:'cursor:grab; font-size:18px; user-select:none;'},['⋮⋮']);
  const title  = el('input',{class:'input', placeholder:'Section title', value:sec.title||''});
  title.addEventListener('input',()=>{ sec.title = title.value; });
  const weight = el('input',{class:'input', type:'number', min:'0', max:'100', step:'1', style:'max-width:120px;', value:sec.weight_pct ?? 0});
  weight.addEventListener('input',()=>{ sec.weight_pct = parseFloat(weight.value||0); });
  left.append(handle, title, el('span',{class:'muted'},['Weight %']), weight);

  const right = el('div',{},[
    el('button',{type:'button',class:'btn btn-gray small', 'data-action':'toggle-section', 'data-index':si},[sec.collapsed ? 'Expand' : 'Collapse']),
    el('button',{type:'button',class:'btn btn-red small', 'data-action':'remove-section', 'data-index':si},['Remove'])
  ]);
  header.append(left,right);
  card.append(header);

  const body = el('div',{ 'data-role':'section-body', style: sec.collapsed ? 'display:none;' : '' });

  const qWrap = el('div',{'data-role':'question-wrap', 'data-section-index':si});
  body.append(qWrap);

  (sec.questions||[]).forEach((q, qi) => qWrap.append(questionBlock(sec, si, q, qi)));

  const addQ = el('button',{type:'button', class:'btn btn-blue small', 'data-action':'add-question', 'data-section-index':si},['+ Add Question']);
  body.append(addQ);

  card.append(body);
  return card;
}

function questionBlock(sec, si, q, qi){
  const box = el('div',{class:'card question-card', 'data-section-index':si, 'data-question-index':qi});

  const r1 = el('div',{class:'row', style:'align-items:flex-end;'});
  const text = el('textarea',{class:'input', placeholder:'Question text', rows:'2'});
  text.value = q.prompt || '';
  text.addEventListener('input',()=>{ q.prompt = text.value; });

  const weight = el('input',{class:'input', type:'number', min:'0', max:'100', step:'1', style:'max-width:120px;', value:q.weight_pct ?? 0});
  weight.addEventListener('input',()=>{ q.weight_pct = parseFloat(weight.value||0); });

  const typeSel = el('select',{class:'input', style:'max-width:200px;'});
  (TYPES||[]).forEach(t=>{
    const opt = el('option',{value:t.slug},[typeLabel(t.slug)]);
    if((q.type_slug||'likert')===t.slug) opt.selected = true;
    typeSel.append(opt);
  });
  typeSel.addEventListener('change',()=>{
    q.type_slug = typeSel.value;
    q.type_id   = typeIdFromSlug(q.type_slug);
    if(q.type_slug==='likert'){
      q.likert_max = q.likert_max || 5;
      q.anchors = Array.isArray(q.anchors) ? q.anchors : [];
      q.anchors_values = Array.isArray(q.anchors_values) ? q.anchors_values.map(x=>Number(x)) : [];
    } else if(q.type_slug==='single_choice' || q.type_slug==='multi_choice'){
      q.options = Array.isArray(q.options) ? q.options : [];
    }
    renderAll();
  });

  r1.append(
    el('div',{style:'flex:1;'},[el('label',{},['Question']), text]),
    el('div',{style:'max-width:120px;'},[el('label',{},['Weight %']), weight]),
    el('div',{style:'max-width:200px;'},[el('label',{},['Type']), typeSel]),
    el('div',{style:'max-width:120px; align-self:flex-end;'},[
      el('button',{type:'button',class:'btn btn-red small','data-action':'remove-question','data-section-index':si,'data-question-index':qi},['Remove'])
    ])
  );
  box.append(r1);

  // Likert options editor
  if((q.type_slug||'likert')==='likert'){
    const r2 = el('div',{class:'row', style:'align-items:flex-end; margin-top:6px;'});
    const maxIn = el('input',{class:'input', type:'number', min:'3', max:'7', step:'1', style:'max-width:120px;', value:q.likert_max ?? 5});
    maxIn.addEventListener('input',()=>{
      const n = Math.max(3, Math.min(7, parseInt(maxIn.value||5,10)));
      q.likert_max = n;
      // resize anchors arrays
      q.anchors = q.anchors || [];
      q.anchors_values = q.anchors_values || [];
      if(q.anchors.length > n) q.anchors.length = n;
      while(q.anchors.length < n) q.anchors.push('');
      if(q.anchors_values.length > n) q.anchors_values.length = n;
      while(q.anchors_values.length < n) q.anchors_values.push('');
      renderAll();
    });

    r2.append(el('div',{style:'max-width:160px;'},[el('label',{},['Scale size 3..7']), maxIn]));
    box.append(r2);

    // anchors grid
    const list = el('div', {style:'margin-top:6px; display:grid; grid-template-columns: 1fr 120px; gap:8px;'});
    const n = Math.max(3, Math.min(7, parseInt(q.likert_max||5,10)));
    for(let i=0;i<n;i++){
      const lbl = el('input',{class:'input', placeholder:`Anchor ${i+1} label`, value:q.anchors?.[i]||''});
      lbl.addEventListener('input',()=>{ q.anchors[i] = lbl.value; });

      const val = el('input',{class:'input', type:'number', step:'0.01', placeholder:`Anchor ${i+1} value`, value:(q.anchors_values?.[i]??(i+1))});
      val.addEventListener('input',()=>{ q.anchors_values[i] = parseFloat(val.value||0); });

      list.append(lbl, val);
    }
    box.append(list);
  }

  // Choice options editor
  if((q.type_slug==='single_choice') || (q.type_slug==='multi_choice')){
    const hdr = el('div',{class:'row', style:'justify-content:space-between; align-items:center; margin-top:6px;'});
    hdr.append(el('h4',{style:'margin:0; font-size:14px;'},['Options']));
    hdr.append(el('button',{type:'button',class:'btn btn-blue small', 'data-action':'add-option','data-section-index':si,'data-question-index':qi},['+ Add Option']));
    box.append(hdr);

    const optsWrap = el('div',{'data-role':'options-wrap','data-section-index':si,'data-question-index':qi});
    (q.options||[]).forEach((o, oi)=>{
      const row = el('div',{class:'row', style:'align-items:flex-end;'});
      const label = el('input',{class:'input', placeholder:'Option label', value:o.label||''});
      label.addEventListener('input',()=>{ o.label = label.value; });
      const weight = el('input',{class:'input', type:'number', step:'0.01', style:'max-width:120px;', value:o.value_numeric ?? 0});
      weight.addEventListener('input',()=>{ o.value_numeric = parseFloat(weight.value||0); });
      const del = el('button',{type:'button',class:'btn btn-red small','data-action':'remove-option','data-section-index':si,'data-question-index':qi,'data-option-index':oi},['Remove']);
      row.append(
        el('div',{style:'flex:1;'},[el('label',{},['Label']), label]),
        el('div',{style:'max-width:120px;'},[el('label',{},['Value']), weight]),
        el('div',{style:'max-width:120px; align-self:flex-end;'},[del])
      );
      optsWrap.append(row);
    });
    box.append(optsWrap);
  }

  return box;
}

function renderAll(){
  const wrap = document.getElementById('sectionsWrap');
  wrap.innerHTML='';
  tstate.sections.forEach((s,i)=> wrap.append(sectionCard(s,i)));
  enableDragDrop();
}

function enableDragDrop(){
  const wrap = document.getElementById('sectionsWrap');
  Array.from(wrap.children).forEach((card, idx)=>{
    card.addEventListener('dragstart', e=>{
      e.dataTransfer.setData('text/plain', idx);
      card.style.opacity = '0.5';
    });
    card.addEventListener('dragend', ()=>{ card.style.opacity = '1'; });
    card.addEventListener('dragover', e=>{ e.preventDefault(); });
    card.addEventListener('drop', e=>{
      e.preventDefault();
      const from = parseInt(e.dataTransfer.getData('text/plain'),10);
      const to = idx;
      if(Number.isInteger(from) && Number.isInteger(to) && from!==to){
        const [moved] = tstate.sections.splice(from,1);
        tstate.sections.splice(to,0,moved);
        renderAll();
      }
    });
  });
}

document.addEventListener('click', function(e){
  const btn = e.target.closest('button'); if(!btn) return;
  const act = btn.dataset.action; if(!act) return;

  if(act==='add-section'){
    tstate.sections.push({title:'', weight_pct:0, collapsed:false, questions:[]});
    renderAll();
    const cards = document.querySelectorAll('.section-card');
    if(cards.length) cards[cards.length-1].scrollIntoView({behavior:'smooth', block:'center'});
    return;
  }
  if(act==='remove-section'){
    const i = parseInt(btn.dataset.index,10);
    if(Number.isInteger(i)){ tstate.sections.splice(i,1); renderAll(); }
    return;
  }
  if(act==='toggle-section'){
    const i = parseInt(btn.dataset.index,10);
    if(Number.isInteger(i)){ tstate.sections[i].collapsed = !tstate.sections[i].collapsed; renderAll(); }
    return;
  }
  if(act==='add-question'){
    const si = parseInt(btn.dataset.sectionIndex,10);
    if(Number.isInteger(si)){
      tstate.sections[si].questions.push({prompt:'', type_slug:'likert', type_id:typeIdFromSlug('likert'), weight_pct:0, likert_max:5, anchors:[], anchors_values:[] , options:[]});
      renderAll();
      const last = document.querySelector(`.section-card[data-index="${si}"] textarea.input:last-of-type`);
      if(last) last.focus();
    }
    return;
  }
  if(act==='remove-question'){
    const si = parseInt(btn.dataset.sectionIndex,10);
    const qi = parseInt(btn.dataset.questionIndex,10);
    if(Number.isInteger(si) && Number.isInteger(qi)){
      tstate.sections[si].questions.splice(qi,1);
      renderAll();
    }
    return;
  }
  if(act==='add-option'){
    const si = parseInt(btn.dataset.sectionIndex,10);
    const qi = parseInt(btn.dataset.questionIndex,10);
    if(Number.isInteger(si) && Number.isInteger(qi)){
      const q = tstate.sections[si].questions[qi];
      q.options = q.options || [];
      q.options.push({label:'', value_numeric:0});
      renderAll();
      const wrap = document.querySelector(`[data-role="options-wrap"][data-section-index="${si}"][data-question-index="${qi}"]`);
      if(wrap){
        const last = wrap.querySelector('input.input:last-of-type');
        if(last) last.focus();
      }
    }
    return;
  }
  if(act==='remove-option'){
    const si = parseInt(btn.dataset.sectionIndex,10);
    const qi = parseInt(btn.dataset.questionIndex,10);
    const oi = parseInt(btn.dataset.optionIndex,10);
    if(Number.isInteger(si) && Number.isInteger(qi) && Number.isInteger(oi)){
      const q = tstate.sections[si].questions[qi];
      q.options.splice(oi,1);
      renderAll();
    }
    return;
  }
});

document.getElementById('testBuilderForm').addEventListener('submit', function(e){
  // Validate sections total 100
  const totalSections = (tstate.sections || []).reduce((acc,s)=> acc + (parseFloat(s.weight_pct||0)), 0);
  if(Math.round(totalSections) !== 100){
    e.preventDefault();
    alert('Section weights must sum to 100. Current total: ' + totalSections + '.');
    return;
  }
  // Validate each section questions total 100
  for(let i=0;i<tstate.sections.length;i++){
    const sec = tstate.sections[i];
    const sumQ = (sec.questions||[]).reduce((a,q)=> a + (parseFloat(q.weight_pct||0)), 0);
    if(Math.round(sumQ) !== 100){
      e.preventDefault();
      alert('Questions in section "' + (sec.title||('Section '+(i+1))) + '" must sum to 100. Current total: ' + sumQ + '.');
      return;
    }
  }
  // Finalize for submit
  document.getElementById('payload').value = JSON.stringify({sections:tstate.sections});
  document.getElementById('state_json').value = JSON.stringify({sections:tstate.sections});
});

renderAll();
</script>

<style>
.row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start }
.col { flex:1; min-width:220px }
.card { padding:12px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:12px; background:#fff }
.input { width:100%; padding:8px 10px; border:1px solid #e5e7eb; border-radius:8px; }
.muted { color:#6b7280; font-size:12px }

.section-card { margin-bottom:10px }
.question-card { margin-top:8px; background:#fafafa }
.drag-handle { cursor:grab }

.btn { padding:8px 12px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none }
.btn.small { padding:4px 8px; font-size:12px }
.btn-blue { background:#2563eb; color:#fff; border-color:#1d4ed8 }
.btn-gray { background:#6b7280; color:#fff; border-color:#4b5563 }
.btn-red { background:#dc2626; color:#fff; border-color:#b91c1c }
.btn-green { background:#16a34a; color:#fff; border-color:#15803d }
.btn-amber { background:#f59e0b; color:#111; border-color:#d97706 }
</style>
