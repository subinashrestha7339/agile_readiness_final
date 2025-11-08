<?php use Core\Helpers as H; ?>
<div class="card">
  <h2><?= H::h($run['test_title']) ?> — Results</h2>
  <?php if($baseline): ?>
    <div class="row">
      <div class="card">
        <div class="kpi"><?= H::h($baseline['overall']) ?>%</div>
        <div class="muted">Baseline overall</div>
      </div>
      <div class="card">
        <div class="kpi"><?= $aiResult['overall_score'] ?? '-' ?><?= isset($aiResult['overall_score'])?'%':'' ?></div>
        <div class="muted">AI overall</div>
      </div>
      <div class="card">
        <div class="kpi"><?= $cohort['avg_overall'] ? number_format($cohort['avg_overall'],1) : '-' ?><?= $cohort['avg_overall']?'%':'' ?></div>
        <div class="muted">Cohort avg</div>
      </div>
    </div>
    <h3>Section Scores</h3>
    <?php foreach($baseline['sections'] as $sec): ?>
      <div style="margin:8px 0;">
        <div><b><?= H::h($sec['title']) ?></b> — <?= H::h($sec['score']) ?>%</div>
        <div class="progress"><span style="width:<?= floatval($sec['score']) ?>%"></span></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if($aiResult): ?>
    <h3>AI Summary</h3>
    <p><?= H::h($aiResult['summary'] ?? ($run['deepseek_summary'] ?? '')) ?></p>
    <?php if(!empty($aiResult['findings'])): ?>
      <h4>Key Findings</h4>
      <ul><?php foreach($aiResult['findings'] as $f): ?><li><?= H::h($f) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if(!empty($aiResult['recommendations'])): ?>
      <h4>Recommendations</h4>
      <ul><?php foreach($aiResult['recommendations'] as $r): ?><li><?= H::h($r) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  <?php else: ?>
    <div class="notice">AI scoring is being prepared. You can still view your baseline and return later.</div>
  <?php endif; ?>

  <p><a class="btn" href="?route=chat&attempt_id=<?= intval($run['id']) ?>">Ask AI about this result</a></p>
</div>
