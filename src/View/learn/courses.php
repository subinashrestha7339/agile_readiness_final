<?php use Core\Helpers as H; ?>
<div class="grid">
<?php foreach($courses as $c): ?>
  <div class="card">
    <h3><?= H::h($c['title']) ?></h3>
    <p><?= H::h($c['description'] ?? '') ?></p>
    <a class="btn" href="?route=course&id=<?= intval($c['id']) ?>">Open course</a>
  </div>
<?php endforeach; ?>
</div>
