<?php
use Core\Helpers as H;

$csrfField = function() {
    if (method_exists('\Core\Helpers','csrfField')) return \Core\Helpers::csrfField();
    $tok = method_exists('\Core\Helpers','csrfToken') ? \Core\Helpers::csrfToken() : ($_SESSION['csrf_token'] ?? '');
    return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($tok,ENT_QUOTES).'">';
};

$aid = intval($attempt['id'] ?? 0);
$testTitle = $data['test']['title'] ?? 'Test';
$totalQ = 0; $answeredQ = 0; $answeredMap = [];

foreach ($data['sections'] as $s) {
    foreach ($s['questions'] as $q) {
        $qid = intval($q['id']);
        $totalQ++;
        $a = $answers[$qid] ?? null;
        $isAnswered = false;
        if ($q['type_slug']==='short_text' || $q['type_slug']==='long_text') {
            $isAnswered = $a && trim(strval($a['answer_text'] ?? '')) !== '';
        } elseif ($q['type_slug']==='multi_choice') {
            $isAnswered = $a && trim(strval($a['option_id'] ?? '')) !== '';
        } else {
            $isAnswered = $a && intval($a['option_id'] ?? 0) > 0;
        }
        if ($isAnswered) { $answeredQ++; $answeredMap[$qid] = true; }
    }
}
?>
<style>
.section-header{background:#1f7aec;color:#fff;padding:10px 12px;border-radius:8px;margin:18px 0 10px 0;font-weight:600}
.q-block{border:1px solid #e6e6e6;border-radius:8px;padding:12px;margin:10px 0}
.q-block.missing{border-color:#e53935;box-shadow:0 0 0 2px rgba(229,57,53,0.08) inset}
.q-title{font-weight:600;margin-bottom:8px}
.q-help{font-size:12px;color:#666}
.q-options{display:flex;flex-direction:column;gap:6px;margin-top:6px}
.save-status{font-size:12px;margin-left:6px}
.save-status.saving{color:#6a6a6a}
.save-status.ok{color:#2e7d32}
.save-status.err{color:#e53935}
.progress-wrap{display:flex;align-items:center;gap:10px;margin:10px 0 16px 0}
.progress-bar{flex:1;height:10px;background:#eee;border-radius:999px;overflow:hidden}
.progress-bar > span{display:block;height:10px;background:#1f7aec}
.floating-save{position:fixed;right:18px;bottom:18px;z-index:1000}
.floating-save .btn{padding:12px 16px;border:none;border-radius:999px;background:#1f7aec;color:#fff;cursor:pointer}
.floating-save .btn[disabled]{opacity:.6;cursor:not-allowed}
.badge-muted{background:#f1f1f1;color:#333;border-radius:999px;padding:4px 8px;font-size:12px}
.err-msg{color:#e53935;font-size:12px;margin-top:4px}
</style>

<div data-runner="1" data-assessment="<?= $aid ?>">
  <h2><?= H::h($testTitle) ?></h2>

  <div class="progress-wrap">
    <div class="badge-muted"><span id="answeredCount"><?= $answeredQ ?></span> / <span id="totalCount"><?= $totalQ ?></span> answered</div>
    <div class="progress-bar"><span id="progressFill" style="width: <?= $totalQ ? (intval(($answeredQ/$totalQ)*100)) : 0 ?>%"></span></div>
    <div class="badge-muted"><span id="progressPct"><?= $totalQ ? intval(($answeredQ/$totalQ)*100) : 0 ?></span>%</div>
  </div>

  <?php foreach ($data['sections'] as $s): ?>
    <div class="section-header"><?= H::h($s['title']) ?></div>

    <?php foreach ($s['questions'] as $q): ?>
      <?php
        $qid = intval($q['id']); $type = $q['type_slug'];
        $saved = $answers[$qid] ?? null; $isAnswered = !empty($answeredMap[$qid]);
      ?>
      <div class="q-block" data-qid="<?= $qid ?>" data-type="<?= H::h($type) ?>">
        <div class="q-title"><?= H::h($q['prompt']) ?></div>

        <?php if ($type==='short_text'): ?>
          <input class="js-answer" type="text" value="<?= H::h($saved['answer_text'] ?? '') ?>" style="width:100%;max-width:640px">
        <?php elseif ($type==='long_text'): ?>
          <textarea class="js-answer" rows="4" style="width:100%;max-width:760px"><?= H::h($saved['answer_text'] ?? '') ?></textarea>
        <?php elseif ($type==='multi_choice'): ?>
          <div class="q-options">
            <?php
              $sel = array_filter(array_map('intval', explode(',', strval($saved['option_id'] ?? ''))));
              foreach ($q['options'] as $op):
                $oid = intval($op['id']); $checked = in_array($oid, $sel, true) ? 'checked' : '';
            ?>
              <label><input class="js-answer" type="checkbox" value="<?= $oid ?>" <?= $checked ?>> <?= H::h($op['label']) ?></label>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="q-options">
            <?php
              $sel = intval($saved['option_id'] ?? 0);
              foreach ($q['options'] as $op):
                $oid = intval($op['id']); $checked = $sel === $oid ? 'checked' : '';
            ?>
              <label><input class="js-answer" type="radio" name="q_<?= $qid ?>" value="<?= $oid ?>" <?= $checked ?>> <?= H::h($op['label']) ?></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="q-help">
          <span id="st-<?= $qid ?>" class="save-status <?= $isAnswered ? 'ok' : '' ?>"><?= $isAnswered ? 'Saved' : '' ?></span>
          <div id="err-<?= $qid ?>" class="err-msg" style="display:none"></div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>

  <form id="finishForm" method="post" action="?route=test_finish" class="js-loading-on-submit" style="display:none">
    <?= $csrfField() ?>
    <input type="hidden" name="assessment_id" value="<?= $aid ?>">
  </form>

  <div class="floating-save">
    <button id="saveSubmitBtn" class="btn">Save and submit</button>
  </div>
</div>

<script>
(function(){
  const root = document.querySelector('[data-runner="1"]');
  if(!root) return;

  const aid = root.getAttribute('data-assessment');
  const total = parseInt(document.getElementById('totalCount').textContent, 10) || 0;
  const answeredSet = new Set();
  document.querySelectorAll('.q-block').forEach(b=>{
    const qid = parseInt(b.getAttribute('data-qid'),10);
    const st = document.getElementById('st-'+qid);
    if(st && st.classList.contains('ok')) answeredSet.add(qid);
  });

  function setStatus(qid, mode, msg){
    const st = document.getElementById('st-'+qid);   // FIXED: removed stray quote
    const err = document.getElementById('err-'+qid);
    if(st){ st.classList.remove('saving','ok','err'); }
    if(err){ err.style.display = 'none'; err.textContent = ''; }
    if(mode==='saving'){ st && st.classList.add('saving'); st && (st.textContent='Saving...'); }
    else if(mode==='ok'){ st && st.classList.add('ok'); st && (st.textContent='Saved'); }
    else if(mode==='err'){
      st && st.classList.add('err');
      st && (st.textContent='Save failed');
      if(err && msg){ err.textContent = msg; err.style.display = 'block'; }
    }
  }

  function updateProgress(){
    const answered = answeredSet.size;
    const pct = total ? Math.floor((answered/total)*100) : 0;
    document.getElementById('answeredCount').textContent = answered;
    document.getElementById('progressPct').textContent = pct;
    document.getElementById('progressFill').style.width = pct + '%';
  }

  function collectAnswer(block){
    const type = block.getAttribute('data-type');
    if(type==='short_text' || type==='long_text'){
      const el = block.querySelector('.js-answer');
      return { type, value: el ? el.value.trim() : '' };
    }
    if(type==='multi_choice'){
      const vals = [];
      block.querySelectorAll('.js-answer[type="checkbox"]').forEach(cb=>{
        if(cb.checked) vals.push(cb.value);
      });
      return { type, values: vals };
    }
    const checked = block.querySelector('.js-answer[type="radio"]:checked');
    return { type, value: checked ? checked.value : '' };
  }

  async function saveAnswer(block){
    const qid = parseInt(block.getAttribute('data-qid'),10);
    const data = collectAnswer(block);

    const payload = new URLSearchParams();
    payload.set('assessment_id', aid);
    payload.set('question_id', qid);
    payload.set('type', data.type);
    if(data.type==='multi_choice'){
      const arr = data.values || [];
      if(arr.length===0) { payload.append('answer', ''); }
      else { arr.forEach(v=>payload.append('answer[]', v)); }
    } else {
      payload.set('answer', data.value || '');
    }

    setStatus(qid, 'saving');
    try{
      const res = await fetch('?route=test_save', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},
        credentials: 'same-origin',
        body: payload.toString()
      });

      let text = '';
      try { text = await res.text(); } catch(_){}
      let json = null;
      try { json = JSON.parse(text); } catch(_){}

      if(res.ok && json && json.ok===true){
        if(isAnswered(block)) {
          answeredSet.add(qid);
          block.classList.remove('missing');
        } else {
          answeredSet.delete(qid);
        }
        setStatus(qid, 'ok');
        updateProgress();
      } else {
        const msg = (json && (json.error || json.message)) ? String(json.error || json.message) : (text || 'unknown_error');
        setStatus(qid, 'err', msg);
      }
    }catch(e){
      setStatus(qid, 'err', e && e.message ? e.message : 'network_error');
    }
  }

  function isAnswered(block){
    const type = block.getAttribute('data-type');
    if(type==='short_text' || type==='long_text'){
      const el = block.querySelector('.js-answer');
      return !!(el && el.value.trim().length>0);
    }
    if(type==='multi_choice'){
      return block.querySelectorAll('.js-answer[type="checkbox"]:checked').length>0;
    }
    return !!block.querySelector('.js-answer[type="radio"]:checked');
  }

  root.addEventListener('change', function(e){
    const el = e.target;
    if(!el.classList.contains('js-answer')) return;
    const block = el.closest('.q-block');
    if(block) saveAnswer(block);
  });
  root.addEventListener('blur', function(e){
    const el = e.target;
    if(!el.classList.contains('js-answer')) return;
    if(el.tagName==='INPUT' || el.tagName==='TEXTAREA'){
      const block = el.closest('.q-block');
      if(block) saveAnswer(block);
    }
  }, true);

  const submitBtn = document.getElementById('saveSubmitBtn');
  submitBtn.addEventListener('click', function(ev){
    ev.preventDefault();
    const missing = [];
    document.querySelectorAll('.q-block').forEach(b=>{
      if(!isAnswered(b)) missing.push(b);
    });
    if(missing.length>0){
      missing.forEach(b=>b.classList.add('missing'));
      missing[0].scrollIntoView({behavior:'smooth', block:'center'});
      alert('Please answer all questions before submitting');
      return;
    }
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';
    document.getElementById('finishForm').submit();
  });

  updateProgress();
})();
</script>
