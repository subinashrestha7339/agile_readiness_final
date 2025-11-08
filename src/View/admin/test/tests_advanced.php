<?php use Core\Helpers as H; ?>
<div class="card">
  <h2>Manage Tests</h2>

  <form method="get" class="row" style="gap:8px; margin:8px 0;">
    <input type="hidden" name="route" value="admin_tests">
    <input class="input" name="q" placeholder="Search" value="<?= H::h($_GET['q'] ?? '') ?>" style="max-width:280px;">
    <?php $status = $_GET['status'] ?? 'all'; ?>
    <select class="input" name="status" style="max-width:180px;">
      <option value="all"      <?= $status==='all'?'selected':'' ?>>All</option>
      <option value="active"   <?= $status==='active'?'selected':'' ?>>Active</option>
      <option value="archived" <?= $status==='archived'?'selected':'' ?>>Archived</option>
    </select>

    <a class="btn btn-blue" href="?route=admin_test_edit">+ New Test</a>
    <a class="btn btn-amber" href="?route=admin_test_import">Import from JSON</a>
    <a class="btn btn-gray" href="?route=admin_test_sample_json">Download sample JSON</a>
  </form>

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
      <?php $stat = $stats[intval($t['id'])] ?? null; ?>
      <tr>
        <td><?= H::h($t['title']) ?></td>
        <td><?= intval($t['is_active']) ? 'Active' : 'Archived' ?></td>
        <td><?= intval($stat['sec_count'] ?? 0) ?></td>
        <td><?= intval($stat['q_count'] ?? 0) ?></td>
        <td style="display:flex; gap:6px; align-items:center; white-space:nowrap;">
          <a class="btn btn-gray small" href="?route=admin_test_edit&id=<?= intval($t['id']) ?>">Edit</a>
          <a class="btn btn-blue small" href="?route=admin_test_edit&id=<?= intval($t['id']) ?>&preview=1">Preview</a>
          <a class="btn btn-blue small" href="?route=admin_test_edit&id=<?= intval($t['id']) ?>&copy=1">Duplicate</a>

          <?php if (intval($t['is_active'])): ?>
            <a class="btn btn-amber small" href="?route=admin_test_archive&id=<?= intval($t['id']) ?>">Archive</a>
          <?php else: ?>
            <a class="btn btn-green small" href="?route=admin_test_restore&id=<?= intval($t['id']) ?>">Restore</a>
            <a class="btn btn-red small" href="?route=admin_test_delete&id=<?= intval($t['id']) ?>" onclick="return confirm('Delete permanently?');">Delete</a>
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
.input { padding:8px 10px; border:1px solid #e5e7eb; border-radius:8px; }
.btn { padding:8px 12px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none }
.btn.small { padding:4px 8px; font-size:12px }
.btn-blue { background:#2563eb; color:#fff; border-color:#1d4ed8 }
.btn-gray { background:#6b7280; color:#fff; border-color:#4b5563 }
.btn-amber { background:#f59e0b; color:#111; border-color:#d97706 }
.btn-green { background:#16a34a; color:#fff; border-color:#15803d }
.btn-red { background:#dc2626; color:#fff; border-color:#b91c1c }
.card { padding:12px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:12px; background:#fff }
</style>
