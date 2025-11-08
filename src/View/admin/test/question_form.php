<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:700px;margin:0 auto;">
  <h2><?= H::h($title) ?></h2>
  <form method="post">
    <?= H::csrfField() ?>
    <label>Prompt</label>
    <textarea class="input" name="prompt" rows="3" required><?= H::h($q['prompt'] ?? '') ?></textarea>
    <div class="row">
      <div>
        <label>Type</label>
        <select class="input" name="type_id" required>
          <?php foreach($types as $t): ?>
            <option value="<?= intval($t['id']) ?>" <?= (!empty($q['type_id']) && intval($q['type_id'])===intval($t['id']))?'selected':'' ?>><?= H::h($t['slug']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Weight %</label>
        <input class="input" type="number" step="0.01" name="weight_pct" value="<?= H::h($q['weight_pct'] ?? '0') ?>">
      </div>
    </div>
    <div style="margin-top:10px;">
      <button class="btn">Save</button>
      <a class="btn link" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</div>
