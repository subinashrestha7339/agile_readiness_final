<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:800px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Title</label>
    <input class="input" name="title" value="<?= H::h($ch['title'] ?? '') ?>" required>
    <label>Description</label>
    <textarea class="input" name="description" rows="2"><?= H::h($ch['description'] ?? '') ?></textarea>
    <label>Reading HTML</label>
    <textarea class="input" name="reading_html" rows="5"><?= H::h($ch['reading_html'] ?? '') ?></textarea>
    <div class="row">
      <div>
        <label>Playlist ID (optional)</label>
        <input class="input" name="playlist_id" value="<?= H::h($ch['playlist_id'] ?? '') ?>">
      </div>
      <div>
        <label>Display Order</label>
        <input class="input" type="number" name="display_order" value="<?= H::h($ch['display_order'] ?? '0') ?>">
      </div>
      <div>
        <label>Published</label>
        <input type="checkbox" name="is_published" <?= !empty($ch['is_published'])?'checked':'' ?>>
      </div>
    </div>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
