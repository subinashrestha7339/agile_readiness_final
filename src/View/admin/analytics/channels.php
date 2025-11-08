<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Recommended Channels</h2>
    <a class="btn" href="?route=admin_channel_edit&course_id=<?= intval($_GET['course_id'] ?? 0) ?>">Add Channel</a>
  </div>
  <table class="table">
    <thead><tr><th>Channel ID</th><th>Title</th><th>Pos</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($channels as $ch): ?>
        <tr>
          <td><?= H::h($ch['channel_id']) ?></td>
          <td><?= H::h($ch['title_cache'] ?? '') ?></td>
          <td><?= H::h($ch['position']) ?></td>
          <td><a class="btn link" href="?route=admin_channel_edit&course_id=<?= intval($_GET['course_id'] ?? 0) ?>&id=<?= intval($ch['id']) ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
