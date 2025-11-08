<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Recommended Playlists</h2>
    <a class="btn" href="?route=admin_playlist_edit&course_id=<?= intval($_GET['course_id'] ?? 0) ?>">Add Playlist</a>
  </div>
  <table class="table">
    <thead><tr><th>Playlist ID</th><th>Title</th><th>Count</th><th>Pos</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($playlists as $pl): ?>
        <tr>
          <td><?= H::h($pl['playlist_id']) ?></td>
          <td><?= H::h($pl['title_cache'] ?? '') ?></td>
          <td><?= H::h($pl['item_count_cache'] ?? '') ?></td>
          <td><?= H::h($pl['position']) ?></td>
          <td><a class="btn link" href="?route=admin_playlist_edit&course_id=<?= intval($_GET['course_id'] ?? 0) ?>&id=<?= intval($pl['id']) ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
