<?php use Core\Helpers as H; ?>
<?php $current = $current ?? ($videos[0] ?? null); if(!$current){ ?>
<div class="card"><h3>No videos in this chapter yet.</h3></div>
<?php return; } ?>
<div class="row" style="gap:16px; align-items:flex-start;">
  <div class="card" style="flex:2; min-width:0;">
    <div class="row" style="justify-content:space-between; align-items:center; margin-bottom:8px;">
      <a class="btn btn-view small" href="?route=course&id=<?= intval($course['id']) ?>">← Back to course</a>
      <div style="color:#6b7280">Chapter: <?= H::h($chapter['title']) ?></div>
    </div>
    <div class="video-player" style="position:relative; padding-top:56.25%; background:#000;">
      <iframe
        id="ytPlayer"
        src="https://www.youtube.com/embed/<?= H::h($current['youtube_video_id']) ?>?rel=0&enablejsapi=1"
        allowfullscreen
        style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"></iframe>
    </div>

    <div class="row" style="margin-top:10px; gap:8px;">
      <form method="post" action="?route=mark_watched">
        <input type="hidden" name="csrf" value="<?= H::csrfToken() ?>">
        <input type="hidden" name="course_id" value="<?= intval($course['id']) ?>">
        <input type="hidden" name="chapter_id" value="<?= intval($chapter['id']) ?>">
        <input type="hidden" name="video_id" value="<?= H::h($current['youtube_video_id']) ?>" data-mark-watched>
        <button class="btn btn-primary small" type="submit">Mark watched</button>
      </form>

      <?php
        $pdo = \Core\Database::pdo();
        $ordercol = \Core\Database::hasColumn('chapters','display_order') ? 'display_order' : 'id';
        $sibs = $pdo->prepare("SELECT id,title FROM chapters WHERE course_id=? ORDER BY {$ordercol}, id");
        $sibs->execute([intval($course['id'])]);
        $list = $sibs->fetchAll();
        $prevId = null;
        $nextId = null;
        for($i = 0; $i < count($list); $i++){
          if(intval($list[$i]['id']) === intval($chapter['id'])){
            if($i > 0) $prevId = intval($list[$i-1]['id']);
            if($i < count($list) - 1) $nextId = intval($list[$i+1]['id']);
            break;
          }
        }
      ?>
      <?php if($prevId): ?>
        <a class="btn btn-primary-soft small" href="?route=chapter&id=<?= $prevId ?>&course_id=<?= intval($course['id']) ?>">← Prev chapter</a>
      <?php endif; ?>
      <?php if($nextId): ?>
        <a class="btn btn-primary-soft small" href="?route=chapter&id=<?= $nextId ?>&course_id=<?= intval($course['id']) ?>">Next chapter →</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card" style="flex:1;">
    <h3>Videos</h3>
    <ul style="list-style:none; padding:0; margin:0;">
      <?php foreach($videos as $v): ?>
        <li class="video-item" data-video="<?= H::h($v['youtube_video_id']) ?>"
            style="display:flex; gap:8px; cursor:pointer; padding:8px; border-radius:8px;<?= $v['youtube_video_id'] === $current['youtube_video_id'] ? ' background:#eef2ff;' : '' ?>">
          <?php if(!empty($v['thumb_url_cache'])): ?>
            <img src="<?= H::h($v['thumb_url_cache']) ?>" style="width:96px; height:auto; border-radius:8px;">
          <?php endif; ?>
          <div style="flex:1; min-width:0;">
            <div class="text-ellipsis" style="font-weight:600;">
              <?= H::h($v['title_cache'] ?? $v['youtube_video_id']) ?>
            </div>
            <?php if(!empty($v['duration_seconds'])): ?>
              <div class="muted" style="font-size:12px;"><?= intval($v['duration_seconds']) ?>s</div>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<script>
document.querySelectorAll('.video-item').forEach(li => {
  li.addEventListener('click', () => {
    const vid = li.dataset.video;
    const iframe = document.getElementById('ytPlayer');
    iframe.src = "https://www.youtube.com/embed/" + vid + "?rel=0&autoplay=1&enablejsapi=1";
    document.querySelector('[data-mark-watched]').value = vid;
    document.querySelectorAll('.video-item').forEach(x => x.style.background = 'transparent');
    li.style.background = '#eef2ff';
    if(history && history.pushState){
      const url = new URL(window.location.href);
      url.searchParams.set('video', vid);
      history.pushState(null, "", url.toString());
    }
  });
});
</script>
