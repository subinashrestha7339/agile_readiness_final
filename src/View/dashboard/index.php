<?php use Core\Helpers as H; ?>
<div class="grid">
  <div class="card">
    <h3>Available Tests</h3>
    <table class="table">
      <thead><tr><th>Title</th><th></th></tr></thead>
      <tbody>
      <?php foreach($tests as $t): ?>
        <tr>
          <td><?= H::h($t['title']) ?></td>
          <td><a class="btn btn-primary-soft" href="?route=test_start&id=<?= intval($t['id']) ?>">Start</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card">
    <h3>Your Attempts</h3>
    <table class="table">
      <thead><tr><th>Test</th><th>Started</th><th>Status</th><th>Score</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($attempts as $a): $status = $a['completed_at'] ? 'Completed' : 'In progress'; ?>
        <tr>
          <td><?= H::h($a['title']) ?></td>
          <td><?= H::h($a['started_at'] ?? '') ?></td>
          <td><?= H::h($status) ?></td>
          <td><?= $a['overall_score'] !== null ? intval($a['overall_score']).'%' : '-' ?></td>
          <td class="cell-actions">
            <?php if($a['completed_at']): ?>
              <a class="btn link" href="?route=test_results&id=<?= intval($a['id']) ?>">View</a>
              <a class="btn link" href="?route=chat&attempt_id=<?= intval($a['id']) ?>">Ask AI</a>
            <?php else: ?>
              <a class="btn link" class="btn btn-primary-soft" href="?route=test_resume&id=<?= intval($a['id']) ?>">Continue</a>
            <?php endif; ?>
            <a class="btn link" href="?route=attempt_delete&id=<?= intval($a['id']) ?>">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card">
    <h3>Courses</h3>
    <ul>
    <?php foreach($courses as $c): ?>
      <li><a href="?route=course&id=<?= intval($c['id']) ?>"><?= H::h($c['title']) ?></a></li>
    <?php endforeach; ?>
    </ul>
  </div>
</div>
