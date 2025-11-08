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
        <label>Publish</label>
        <input type="checkbox" name="is_published" <?= !empty($test['is_published']) ? 'checked' : '' ?>>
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

    <div id="sectionsWrap" class="sections-sortable"></div>

    <div style="margin-top:10px;">
      <button type="button" class="btn btn-blue" data-action="add-section">+ Add Section</button>
    </div>

    <div class="muted" style="margin-top:8px;">Each test: sections total 100. Each section: questions total 100.</div>
  </div>

  <input type="hidden" name="payload" id="payload">
  <div class="row" style="justify-content:flex-end; gap:8px;">
    <a href="?route=admin_tests" class="btn btn-gray">Cancel</a>
    <button type="submit" class="btn btn-blue">Save Test</button>
  </div>
</form>

<script>
let tstate = <?= json_encode($init ?? ['sections'=>[]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;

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

function sectionCard(sec, si){
  sec.questions = sec.questions || [];
  const card = el('div',{class:'card section-card', draggable:'true', 'data-index':si});

  const header = el('div',{class:'row', style:'justify-content:space-between; align-items:center;'});
  const left   = el('div',{class:'row', style:'gap:8px; align-items:center;'});
  const handle = el('span',{class:'drag-handle', style:'cursor:grab; font-size:18px; user-select:none;'},['⋮⋮']);
  const title  = el('input',{class:'input', placeholder:'Section title', value:sec.title||sec.name||''});
  title.addEventListener('input',()=>{ sec.title = title.value; sec.name = sec.title; });
  const weight = el('input',{class:'input', type:'number', min:'0', max:'100', step:'1', style:'max-width:120px;', value:sec.weight ?? sec.weight_pct ?? 0});
  weight.addEventListener('input',()=>{ sec.weight = parseInt(weight.value||0,10); sec.weight_pct = sec.weight; });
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

  sec.questions.forEach((q, qi) => qWrap.append(questionBlock(si, q, qi)));

  const addQ = el('button',{type:'button', class:'btn btn-blue small', 'data-action':'add-question', 'data-section-index':si},['+ Add Question']);
  body.append(addQ);

  card.append(body);
  return card;
}

function questionBlock(si, q, qi){
  q.options = q.options || [];
  const box = el('div',{class:'card question-card', 'data-section-index':si, 'data-question-index':qi});

  const r1 = el('div',{class:'row', style:'align-items:flex-end;'});
  const text = el('textarea',{class:'input', placeholder:'Question text', rows:'2'});
  text.value = q.text || q.prompt || '';
  text.addEventListener('input',()=>{ q.text = text.value; q.prompt = q.text; });

  const weight = el('input',{class:'input', type:'number', min:'0', max:'100', step:'1', style:'max-width:120px;', value:q.weight ?? q.weight_pct ?? 0});
  weight.addEventListener('input',()=>{ q.weight = parseInt(weight.value||0,10); q.weight_pct = q.weight; });

  const typeSel = el('select',{class:'input', style:'max-width:200px;'});
  const types = [
    {v:'likert', label:'Likert scale'},
    {v:'single_choice', label:'Single choice'},
    {v:'multi_choice', label:'Multiple choice'},
    {v:'short_text', label:'Short text'},
    {v:'long_text', label:'Long text'}
  ];
  const currentType = q.type || q.type_slug || 'likert';
  types.forEach(t=>{
    const opt = el('option',{value:t.v},[t.label]);
    if(currentType===t.v) opt.selected = true;
    typeSel.append(opt);
  });
  typeSel.addEventListener('change',()=>{ q.type = typeSel.value; q.type_slug = q.type; renderAll(); });

  r1.append(
    el('div',{style:'flex:1;'},[el('label',{},['Question']), text]),
    el('div',{style:'max-width:120px;'},[el('label',{},['Weight %']), weight]),
    el('div',{style:'max-width:200px;'},[el('label',{},['Type']), typeSel]),
    el('div',{style:'max-width:120px; align-self:flex-end;'},[
      el('button',{type:'button',class:'btn btn-red small','data-action':'remove-question','data-section-index':si,'data-question-index':qi},['Remove'])
    ])
  );
  box.append(r1);

  const optsHdr = el('div',{class:'row', style:'justify-content:space-between; align-items:center; margin-top:6px;'});
  const isLikert = (q.type || q.type_slug || 'likert') === 'likert';
  optsHdr.append(el('h4',{style:'margin:0; font-size:14px;'},[ isLikert ? 'Likert anchors' : 'Answer options' ]));
  optsHdr.append(el('button',{type:'button',class:'btn btn-blue small', 'data-action':'add-option','data-section-index':si,'data-question-index':qi},['+ Add Option']));
  box.append(optsHdr);

  const optsWrap = el('div',{'data-role':'options-wrap','data-section-index':si,'data-question-index':qi});
  q.options.forEach((o, oi)=>{
    const row = el('div',{class:'row option-row','data-option-index':oi, style:'align-items:flex-end;'});
    const label = el('input',{class:'input', placeholder:isLikert?'Anchor label, for example Strongly agree':'Option label', value:o.label||o.text||''});
    label.addEventListener('input',()=>{ o.label = label.value; o.text = o.label; });
    const weight = el('input',{class:'input', type:'number', min:'0', max:'100', step:'1', style:'max-width:120px;', value:o.weight ?? o.value_numeric ?? 0});
    weight.addEventListener('input',()=>{ o.weight = parseInt(weight.value||0,10); o.value_numeric = o.weight; });
    row.append(
      el('div',{style:'flex:1;'},[el('label',{},['Label']), label]),
      el('div',{style:'max-width:120px;'},[el('label',{},['Weight %']), weight]),
      el('div',{style:'max-width:120px; align-self:flex-end;'},[
        el('button',{type:'button',class:'btn btn-red small','data-action':'remove-option','data-section-index':si,'data-question-index':qi,'data-option-index':oi},['Remove'])
      ])
    );
    optsWrap.append(row);
  });
  box.append(optsWrap);

  return box;
}

function renderAll(){
  const wrap = document.getElementById('sectionsWrap'); wrap.innerHTML='';
  tstate.sections.forEach((s,i)=> wrap.append(sectionCard(s,i)));
  enableDragAndDrop();
}

function enableDragAndDrop(){
  const wrap = document.getElementById('sectionsWrap');
  const cards = Array.from(wrap.querySelectorAll('.section-card'));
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
        const [moved] = tstate.sections.splice(from,1);
        tstate.sections.splice(to,0,moved);
        renderAll();
      }
    });
  });
  Array.from(wrap.children).forEach((el,idx)=> el.setAttribute('data-index', idx));
}

document.addEventListener('click', function(e){
  const btn = e.target.closest('button'); if(!btn) return;
  const act = btn.dataset.action; if(!act) return;

  if(act==='add-section'){
    tstate.sections.push({title:'', name:'', weight:0, weight_pct:0, collapsed:false, questions:[]});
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
      tstate.sections[si].questions.push({text:'', prompt:'', weight:0, weight_pct:0, type:'likert', type_slug:'likert', options:[]});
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
      tstate.sections[si].questions[qi].options.push({label:'', text:'', weight:0, value_numeric:0});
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
      tstate.sections[si].questions[qi].options.splice(oi,1);
      renderAll();
    }
    return;
  }
});

document.getElementById('testBuilderForm').addEventListener('submit', function(e){
  const totalSections = (tstate.sections || []).reduce((acc,s)=> acc + (parseInt(s.weight ?? s.weight_pct ?? 0,10)), 0);
  if(totalSections !== 100){
    e.preventDefault();
    alert('Section weights must sum to 100%. Current total: ' + totalSections + '%.');
    return;
  }
  for(let i=0;i<tstate.sections.length;i++){
    const sec = tstate.sections[i];
    const sumQ = (sec.questions||[]).reduce((a,q)=> a + (parseInt(q.weight ?? q.weight_pct ?? 0,10)), 0);
    if(sumQ !== 100){
      e.preventDefault();
      alert('Questions in section "' + (sec.title||('Section '+(i+1))) + '" must sum to 100%. Current total: ' + sumQ + '%.');
      return;
    }
  }
  document.getElementById('payload').value = JSON.stringify(tstate);
});

renderAll();
</script>

<style>
.row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start }
.col { flex:1; min-width:220px }
.card { padding:12px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:12px; background:#fff }
.input { width:100% }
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
</style>
