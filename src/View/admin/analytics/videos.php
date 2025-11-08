<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Chapter Videos</h2>
    <a class="btn" href="?route=admin_video_edit&chapter_id=<?= intval($_GET['chapter_id'] ?? 0) ?>">Add Video</a>
  </div>
  <table class="table">
    <thead><tr><th>YouTube ID</th><th>Title</th><th>Order</th><th>Active</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($videos as $v): ?>
        <tr>
          <td><?= H::h($v['youtube_video_id']) ?></td>
          <td><?= H::h($v['title_cache'] ?? '') ?></td>
          <td><?= intval($v['display_order'] ?? ($v['position'] ?? 0)) ?></td>
          <td><?= intval($v['is_active']) ? 'Yes' : 'No' ?></td>
          <td><a class="btn link" href="?route=admin_video_edit&chapter_id=<?= intval($_GET['chapter_id'] ?? 0) ?>&id=<?= intval($v['id']) ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
