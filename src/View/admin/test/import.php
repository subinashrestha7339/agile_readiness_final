<?php use Core\Helpers as H; ?>
<div class="card" style="max-width:600px;margin:0 auto;">
  <h2>Import Test JSON</h2>
  <form method="post" enctype="multipart/form-data">
    <?= H::csrfField() ?>
    <input type="file" class="input" name="json_file" accept="application/json" required data-json-import>
    <p class="muted">Pick a JSON exported from this app (schema v1). Import runs in a transaction.</p>
    <button class="btn">Import</button>
  </form>
</div>
