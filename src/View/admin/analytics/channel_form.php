<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:700px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Channel ID</label>
    <input class="input" name="channel_id" value="<?= H::h($row['channel_id'] ?? '') ?>" required>
    <label>Title (cache)</label>
    <input class="input" name="title_cache" value="<?= H::h($row['title_cache'] ?? '') ?>">
    <label>Thumb URL (cache)</label>
    <input class="input" name="thumb_url_cache" value="<?= H::h($row['thumb_url_cache'] ?? '') ?>">
    <label>Position</label>
    <input class="input" type="number" name="position" value="<?= H::h($row['position'] ?? '0') ?>">
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
