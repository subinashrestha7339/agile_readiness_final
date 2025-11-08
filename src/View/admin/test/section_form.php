<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:650px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Title</label>
    <input class="input" name="title" value="<?= H::h($section['title'] ?? '') ?>" required>
    <div class="row">
      <div>
        <label>Weight %</label>
        <input class="input" type="number" step="0.01" name="weight_pct" value="<?= H::h($section['weight_pct'] ?? '0') ?>">
      </div>
      <div>
        <label>Display Order</label>
        <input class="input" type="number" name="display_order" value="<?= H::h($section['display_order'] ?? '0') ?>">
      </div>
    </div>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
