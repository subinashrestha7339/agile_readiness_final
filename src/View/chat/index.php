<?php use Core\Helpers as H; $csrf = H::csrfToken(); ?>
<div class="card">
  <h2><?= H::h($title) ?></h2>
  <?php if($aiResult): ?>
    <div class="notice">AI Overall: <b><?= intval($aiResult['overall_score']) ?>%</b></div>
  <?php endif; ?>
  <div class="card" style="max-height:380px; overflow:auto; background:#fff;">
    <?php foreach($messages as $m): ?>
      <div style="margin:6px 0;">
        <b><?= H::h($m['role']) ?></b>: <?= nl2br(H::h($m['message'])) ?>
      </div>
    <?php endforeach; ?>
  </div>
  <form method="post" action="?route=chat_send" class="row">
    <input type="hidden" name="_csrf" value="<?= H::h($csrf) ?>">
    <input type="hidden" name="assessment_id" value="<?= intval($_GET['attempt_id'] ?? 0) ?>">
    <input class="input" name="message" placeholder="Ask for guidance...">
    <button class="btn" data-chat-send type="button">Send</button>
  </form>
</div>
