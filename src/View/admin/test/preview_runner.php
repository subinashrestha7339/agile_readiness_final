<?php use Core\Helpers as H; ?>
<div class="card">
  <h2><?= H::h($title) ?></h2>
  <?php foreach($data['sections'] as $s): ?>
    <div class="card" style="margin-top:10px;">
      <h3><?= H::h($s['title']) ?> <span class="badge"><?= H::h($s['weight_pct']) ?>%</span></h3>
      <?php foreach($s['questions'] as $q): ?>
        <div class="card" style="margin-top:6px; background:#fafafa;">
          <div><strong>Q:</strong> <?= nl2br(H::h($q['prompt'])) ?> <span class="badge"><?= H::h($q['weight_pct']) ?>%</span></div>
          <div style="margin-top:6px;">
            <?php if($q['type_slug']==='single_choice'): ?>
              <em>Single choice options preview</em>
            <?php elseif($q['type_slug']==='multi_choice'): ?>
              <em>Multiple choice options preview</em>
            <?php elseif($q['type_slug']==='likert'): ?>
              <em>Likert scale preview</em>
            <?php else: ?>
              <em>Free text input preview</em>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <div class="note">This is a non-persistent preview; nothing will be saved.</div>
</div>
