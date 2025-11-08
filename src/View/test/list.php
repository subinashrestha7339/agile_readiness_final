<?php use Core\Helpers as H; ?>
<div class="card">
  <h2>Available Tests</h2>
  <table class="table">
    <thead><tr><th>Title</th><th>Description</th><th></th></tr></thead>
    <tbody>
    <?php foreach($tests as $t): ?>
      <tr>
        <td><?= H::h($t['title']) ?></td>
        <td><?= H::h($t['description'] ?? '') ?></td>
        <td><a class="btn" href="?route=test_start&id=<?= intval($t['id']) ?>">Start</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
