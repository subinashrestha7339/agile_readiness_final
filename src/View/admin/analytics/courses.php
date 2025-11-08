<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
    <h2>Courses</h2>
    <div class="row" style="gap:8px;">
      <a class="btn" href="?route=admin_course_edit">New Course</a>
    </div>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>Title</th>
        <th>Status</th>
        <th>Chapters</th>
        <th>Videos</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($courses as $c): ?>
      <tr>
        <td><?= H::h($c['title']) ?></td>
        <td>
          <?= intval($c['is_published']) ? 'Published' : 'Draft' ?>
          <?php if(!empty($c['is_archived'])): ?>
            <span class="badge" style="background:#f59e0b;color:#111;margin-left:6px;">Archived</span>
          <?php endif; ?>
        </td>
        <td><?= intval($c['chapters_count'] ?? 0) ?></td>
        <td><?= intval($c['videos_count'] ?? 0) ?></td>
        <td style="white-space:nowrap;display:flex;gap:6px;align-items:center;">
          <a class="btn link" href="?route=admin_course_edit&id=<?= intval($c['id']) ?>">Edit</a>

          <form method="post" action="?route=admin_course_duplicate" style="display:inline;">
            <?= H::csrfField() ?>
            <input type="hidden" name="id" value="<?= intval($c['id']) ?>">
            <button class="btn link" type="submit">Duplicate</button>
          </form>

          <button class="btn" data-refresh-meta data-course-id="<?= intval($c['id']) ?>" data-csrf="<?= H::csrfToken() ?>">Refresh Metadata</button>

          <?php if(empty($c['is_archived'])): ?>
            <form method="post" action="?route=admin_course_archive" style="display:inline;">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($c['id']) ?>">
              <button class="btn btn-warning-soft" type="submit">Archive</button>
            </form>
          <?php else: ?>
            <form method="post" action="?route=admin_course_restore" style="display:inline;">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($c['id']) ?>">
              <button class="btn btn-success-soft" type="submit">Restore</button>
            </form>
            <form method="post" action="?route=admin_course_delete" style="display:inline;" onsubmit="return confirm('Delete permanently?');">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($c['id']) ?>">
              <button class="btn btn-danger-soft" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
document.querySelectorAll('[data-refresh-meta]').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const id = btn.dataset.courseId
    const csrf = btn.dataset.csrf
    btn.disabled = true
    try{
      await fetch('?route=admin_refresh_metadata', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'csrf='+encodeURIComponent(csrf)+'&id='+encodeURIComponent(id)})
      alert('Refresh queued')
    } finally { btn.disabled = false }
  })
})
</script>
