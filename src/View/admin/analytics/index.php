<?php use Core\Helpers as H; ?>
<div class="grid">
  <div class="card">
    <h2>Tests Overview</h2>
    <table class="table">
      <thead><tr><th>Test</th><th>Attempts</th><th>Avg AI Score</th></tr></thead>
      <tbody>
        <?php foreach($tests as $t): ?>
          <tr>
            <td><?= H::h($t['title']) ?></td>
            <td><?= intval($t['attempts']) ?></td>
            <td><?= $t['avg_ai'] ? number_format($t['avg_ai'],1).'%' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p><a class="btn" href="?route=export_attempts_csv">Export Attempts CSV</a>
       <a class="btn" href="?route=export_answers_csv">Export Answers CSV</a></p>
  </div>
  <div class="card">
    <h2>Recent Completions</h2>
    <table class="table">
      <thead><tr><th>User</th><th>Test</th><th>Completed</th><th>Score</th></tr></thead>
      <tbody>
        <?php foreach($recent as $r): ?>
          <tr>
            <td><?= H::h($r['email']) ?></td>
            <td><?= H::h($r['title']) ?></td>
            <td><?= H::h($r['completed_at']) ?></td>
            <td><?= $r['overall_score']!==null ? intval($r['overall_score']).'%' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
