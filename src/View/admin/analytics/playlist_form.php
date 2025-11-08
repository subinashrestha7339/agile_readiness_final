<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:700px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Playlist ID</label>
    <input class="input" name="playlist_id" value="<?= H::h($row['playlist_id'] ?? '') ?>" required>
    <label>Title (cache)</label>
    <input class="input" name="title_cache" value="<?= H::h($row['title_cache'] ?? '') ?>">
    <label>Thumb URL (cache)</label>
    <input class="input" name="thumb_url_cache" value="<?= H::h($row['thumb_url_cache'] ?? '') ?>">
    <div class="row">
      <div><label>Item Count</label><input class="input" type="number" name="item_count_cache" value="<?= H::h($row['item_count_cache'] ?? '0') ?>"></div>
      <div><label>Position</label><input class="input" type="number" name="position" value="<?= H::h($row['position'] ?? '0') ?>"></div>
    </div>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
