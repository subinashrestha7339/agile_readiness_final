<?php use Core\Helpers as H; ?>
<div class="card">
  <div class="row" style="justify-content:space-between; align-items:center;">
    <h2>Chapters — <?= H::h($course['title']) ?></h2>
    <div class="row" style="gap:8px;">
      <a class="btn" href="?route=admin_course_edit&id=<?= intval($course['id']) ?>">Back to Course</a>
      <a class="btn" href="?route=admin_chapter_edit&course_id=<?= intval($course['id']) ?>">Add Chapter</a>
    </div>
  </div>
  <div class="row" style="gap:8px; margin:8px 0;">
    <input class="input" name="ingest_playlist_id" placeholder="Playlist ID">
    <button class="btn" data-ingest data-csrf="<?= H::csrfToken() ?>" data-chapter-id="" onclick="alert('Open a chapter to ingest via its Videos page.');return false;">Ingest Playlist (use in Videos)</button>
  </div>
  <table class="table">
    <thead><tr><th>Title</th><th>Playlist</th><th>Published</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($chapters as $ch): ?>
        <tr>
          <td><?= H::h($ch['title']) ?></td>
          <td><?= H::h($ch['playlist_id'] ?? '') ?></td>
          <td><?= intval($ch['is_published']) ? 'Yes' : 'No' ?></td>
          <td class="cell-actions">
            <a class="btn link" href="?route=admin_chapter_edit&course_id=<?= intval($course['id']) ?>&id=<?= intval($ch['id']) ?>">Edit</a>
            <a class="btn link" href="?route=admin_videos&chapter_id=<?= intval($ch['id']) ?>">Videos</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
