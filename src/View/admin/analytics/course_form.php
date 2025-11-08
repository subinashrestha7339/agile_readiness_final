<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:700px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Title</label>
    <input class="input" name="title" value="<?= H::h($course['title'] ?? '') ?>" required>
    <label>Description</label>
    <textarea class="input" name="description" rows="3"><?= H::h($course['description'] ?? '') ?></textarea>
    <label>Hero Image URL (optional)</label>
    <input class="input" name="hero_image_url" value="<?= H::h($course['hero_image_url'] ?? '') ?>">
    <label><input type="checkbox" name="is_published" <?= !empty($course['is_published'])?'checked':'' ?>> Published</label>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="?route=admin_courses">Cancel</a>
    </div>
  </form>
</div>
