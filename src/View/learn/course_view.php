<?php use Core\Helpers as H; $uid = intval($_SESSION['user']['id'] ?? 0); ?>
<div class="grid">
  <div class="card">
    <h2><?= H::h($data['course']['title']) ?></h2>
    <p><?= H::h($data['course']['description'] ?? '') ?></p>

    <?php if($data['channels']): ?>
      <h3>Recommended Channels</h3>
      <div class="grid">
        <?php foreach($data['channels'] as $ch): ?>
          <a href="https://youtube.com/channel/<?= H::h($ch['channel_id']) ?>" target="_blank" style="text-decoration:none;">
            <div class="card p1">
              <div style="display:flex; align-items:center; gap:10px;">
                <?php if($ch['thumb_url_cache']): ?>
                  <img src="<?= H::h($ch['thumb_url_cache']) ?>" width="40" height="40" style="border-radius:999px">
                <?php endif; ?>
                <div><?= H::h($ch['title_cache'] ?? $ch['channel_id']) ?></div>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if($data['playlists']): ?>
      <h3 style="margin-top:12px;">Recommended Playlists</h3>
      <div class="grid">
        <?php foreach($data['playlists'] as $pl): ?>
          <a href="https://youtube.com/playlist?list=<?= H::h($pl['playlist_id']) ?>" target="_blank" style="text-decoration:none;">
            <div class="card p2">
              <div class="text-ellipsis" style="font-weight:600;">
                <?= H::h($pl['title_cache'] ?? $pl['playlist_id']) ?>
              </div>
              <?php if($pl['thumb_url_cache']): ?>
                <img src="<?= H::h($pl['thumb_url_cache']) ?>" style="width:100%; border-radius:8px; margin-top:6px;">
              <?php endif; ?>
              <?php if(isset($pl['item_count_cache'])): ?>
                <div class="muted"><?= intval($pl['item_count_cache']) ?> items</div>
              <?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Chapters</h3>
    <ul class="chapters-grid">
      <?php foreach($data['chapters'] as $i => $ch): ?>
        <?php
          $isDone = false;
          if(!empty($ch['videos'])){
            $last = end($ch['videos']);
            $isDone = ($data['progress_video'] ?? '') === ($last['youtube_video_id'] ?? '');
          }
        ?>
        <li>
          <a class="chapter-pill <?= 'p'.(($i % 6) + 1) ?>"
             href="?route=chapter&id=<?= intval($ch['id']) ?>&course_id=<?= intval($data['course']['id']) ?>">
            <span class="title"><?= H::h($ch['title']) ?></span>
            <?php if($isDone): ?>
              <span class="badge" style="margin-left:8px;">✓ Completed</span>
            <?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
