<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:600px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Label</label>
    <input class="input" name="label" value="<?= H::h($opt['label'] ?? '') ?>" required>
    <label>Numeric Value (e.g., 1..5 for Likert)</label>
    <input class="input" type="number" step="0.01" name="value_numeric" value="<?= H::h($opt['value_numeric'] ?? '0') ?>">
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
