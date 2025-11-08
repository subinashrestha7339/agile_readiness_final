<?php use Core\Helpers as H; ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>Questions — <?= H::h($section['title']) ?> <span class="badge"><?= H::h($section['test_title']) ?></span></h2>
    <a class="btn" href="?route=admin_question_edit&section_id=<?= intval($section['id']) ?>">Add Question</a>
  </div>
  <table class="table">
    <thead><tr><th>Prompt</th><th>Type</th><th>Weight %</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($questions as $q): ?>
      <tr>
        <td><?= H::h($q['prompt']) ?></td>
        <td><?= H::h($q['type_slug']) ?></td>
        <td><?= H::h($q['weight_pct']) ?></td>
        <td>
          <a class="btn link" href="?route=admin_question_edit&section_id=<?= intval($section['id']) ?>&id=<?= intval($q['id']) ?>">Edit</a>
          <a class="btn link" href="?route=admin_options&question_id=<?= intval($q['id']) ?>">Options</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
