<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Options</h2>
    <a class="btn" href="?route=admin_option_edit&question_id=<?= intval($_GET['question_id'] ?? 0) ?>">Add Option</a>
  </div>
  <table class="table">
    <thead><tr><th>Label</th><th>Value</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($options as $o): ?>
      <tr>
        <td><?= H::h($o['label']) ?></td>
        <td><?= H::h($o['value_numeric']) ?></td>
        <td><a class="btn link" href="?route=admin_option_edit&question_id=<?= intval($question['id']) ?>&id=<?= intval($o['id']) ?>">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
