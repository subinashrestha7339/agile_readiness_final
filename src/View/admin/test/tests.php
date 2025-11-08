<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
    <h2>Tests</h2>
    <div class="row" style="gap:8px;">
      <a class="btn btn-blue" href="?route=admin_test_edit">New Test</a>
      <!-- Export removed -->
    </div>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>Title</th>
        <th>Status</th>
        <th>Sections</th>
        <th>Questions</th>
        <th style="white-space:nowrap;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tests as $t): ?>
      <tr>
        <td><?= H::h($t['title']) ?></td>
        <td>
          <?= !empty($t['is_published']) ? 'Published' : 'Draft' ?>
          <?php if(!empty($t['is_archived'])): ?><span class="badge badge-amber">Archived</span><?php endif; ?>
        </td>
        <td><?= intval($t['sections_count'] ?? 0) ?></td>
        <td><?= intval($t['questions_count'] ?? 0) ?></td>
        <td style="display:flex; gap:6px; align-items:center; white-space:nowrap;">
          <a class="btn btn-gray small" href="?route=admin_test_edit&id=<?= intval($t['id']) ?>">Edit</a>

          <form method="post" action="?route=admin_test_duplicate" style="display:inline;">
            <?= H::csrfField() ?>
            <input type="hidden" name="id" value="<?= intval($t['id']) ?>">
            <button class="btn btn-blue small" type="submit">Duplicate</button>
          </form>

          <?php if (empty($t['is_archived'])): ?>
            <form method="post" action="?route=admin_test_archive" style="display:inline;">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($t['id']) ?>">
              <button class="btn btn-amber small" type="submit">Archive</button>
            </form>
          <?php else: ?>
            <form method="post" action="?route=admin_test_restore" style="display:inline;">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($t['id']) ?>">
              <button class="btn btn-green small" type="submit">Restore</button>
            </form>
            <form method="post" action="?route=admin_test_delete" style="display:inline;" onsubmit="return confirm('Delete permanently?');">
              <?= H::csrfField() ?>
              <input type="hidden" name="id" value="<?= intval($t['id']) ?>">
              <button class="btn btn-red small" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<style>
.table { width:100%; border-collapse:collapse }
.table th, .table td { padding:10px; border-bottom:1px solid #e5e7eb; text-align:left }
.row { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.badge { padding:2px 6px; border-radius:6px; font-size:12px }
.badge-amber { background:#f59e0b; color:#111 }
.btn { padding:8px 12px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none }
.btn.small { padding:4px 8px; font-size:12px }
.btn-blue { background:#2563eb; color:#fff; border-color:#1d4ed8 }
.btn-gray { background:#6b7280; color:#fff; border-color:#4b5563 }
.btn-amber { background:#f59e0b; color:#111; border-color:#d97706 }
.btn-green { background:#16a34a; color:#fff; border-color:#15803d }
.btn-red { background:#dc2626; color:#fff; border-color:#b91c1c }
.card { padding:12px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:12px; background:#fff }
</style>
