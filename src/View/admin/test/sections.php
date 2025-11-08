<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Sections — <?= H::h($test['title']) ?></h2>
    <a class="btn" href="?route=admin_section_edit&test_id=<?= intval($test['id']) ?>">Add Section</a>
  </div>
  <table class="table">
    <thead><tr><th>Title</th><th>Weight %</th><th>Order</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($sections as $s): ?>
      <tr>
        <td><?= H::h($s['title']) ?></td>
        <td><?= H::h($s['weight_pct']) ?></td>
        <td><?= H::h($s['display_order']) ?></td>
        <td>
          <a class="btn link" href="?route=admin_section_edit&test_id=<?= intval($test['id']) ?>&id=<?= intval($s['id']) ?>">Edit</a>
          <a class="btn link" href="?route=admin_questions&section_id=<?= intval($s['id']) ?>">Questions</a>
          <a class="btn link" href="?route=admin_section_delete&test_id=<?= intval($test['id']) ?>&id=<?= intval($s['id']) ?>" onclick="return confirm('Delete section?')">Delete</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
