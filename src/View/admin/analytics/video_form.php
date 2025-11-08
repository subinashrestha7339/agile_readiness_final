<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:800px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>YouTube Video ID</label>
    <input class="input" name="youtube_video_id" value="<?= H::h($video['youtube_video_id'] ?? '') ?>" required>
    <label>Title (cache)</label>
    <input class="input" name="title_cache" value="<?= H::h($video['title_cache'] ?? '') ?>">
    <label>Thumb URL (cache)</label>
    <input class="input" name="thumb_url_cache" value="<?= H::h($video['thumb_url_cache'] ?? '') ?>">
    <div class="row">
      <div>
        <label>Duration (seconds)</label>
        <input class="input" type="number" name="duration_seconds" value="<?= H::h($video['duration_seconds'] ?? '0') ?>">
      </div>
      <div>
        <label>Order</label>
        <input class="input" type="number" name="display_order" value="<?= H::h($video['display_order'] ?? '0') ?>">
      </div>
      <div>
        <label>Active</label>
        <input type="checkbox" name="is_active" <?= !empty($video['is_active'])?'checked':'' ?>>
      </div>
    </div>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
