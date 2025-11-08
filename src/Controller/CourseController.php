<?php

// src/Controller/CourseController.php

namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;

class CourseController {
    public function list(){
        $pdo = DB::pdo();
        $rows = $pdo->query("SELECT id,title,description,hero_image_url FROM courses WHERE is_published=1 ORDER BY id DESC")->fetchAll();
        $courses = $rows ?: [];
        $title = "Courses";
        ob_start(); include __DIR__."/../View/learn/courses.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    private function getCourse(int $id): array {
        $pdo = DB::pdo();
        $st = $pdo->prepare("SELECT * FROM courses WHERE id=? AND is_published=1");
        $st->execute([$id]); $course = $st->fetch();
        if(!$course) { http_response_code(404); echo "Course not found"; exit; }

        // channels & playlists
        $chs = $pdo->prepare("SELECT * FROM course_channels WHERE course_id=? ORDER BY ".DB::firstExistingColumn('course_channels',['position','id']).", id");
        $chs->execute([$id]); $channels = $chs->fetchAll();

        $pls = $pdo->prepare("SELECT * FROM course_playlists WHERE course_id=? ORDER BY ".DB::firstExistingColumn('course_playlists',['position','id']).", id");
        $pls->execute([$id]); $playlists = $pls->fetchAll();

        // chapters
        $orderCol = DB::firstExistingColumn('chapters',['display_order','position','id']);
        $cst = $pdo->prepare("SELECT * FROM chapters WHERE course_id=? ORDER BY {$orderCol}, id");
        $cst->execute([$id]); $chapters = $cst->fetchAll();
        // Attach videos to each chapter
        foreach($chapters as &$ch){
            $col = DB::firstExistingColumn('chapter_videos',['position','id']);
            $vst = $pdo->prepare("SELECT id, chapter_id, youtube_video_id, title_cache, duration_seconds, thumb_url_cache, position, is_active FROM chapter_videos WHERE chapter_id=? ORDER BY {$col}, id");
            $vst->execute([intval($ch['id'])]);
            $ch['videos'] = $vst->fetchAll();
        }
        unset($ch);
        // user progress
        $uid = intval($_SESSION['user']['id'] ?? 0);
        $prog = null;
        if($uid){
            $pst = $pdo->prepare("SELECT video_id FROM course_progress WHERE user_id=? AND course_id=?");
            $pst->execute([$uid, $id]);
            $prog = $pst->fetchColumn();
        }

        return ['course'=>$course, 'channels'=>$channels,'playlists'=>$playlists,'chapters'=>$chapters];
    }

    public function course(){ $this->view(); }

    public function view(){
        $cid = intval($_GET['id'] ?? 0);
        if(empty($_SESSION['user'])){ header('Location: ?route=login&next='.urlencode($_SERVER['REQUEST_URI'])); exit; }
        $data = $this->getCourse($cid);
        $title = $data['course']['title'];
        $course = $data['course']; $channels=$data['channels']; $playlists=$data['playlists']; $chapters=$data['chapters'];
        ob_start(); include __DIR__."/../View/learn/course_view.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function chapter(){
        $cid = intval($_GET['course_id'] ?? 0);
        $chid = intval($_GET['id'] ?? 0);
        if (!$cid || !$chid) { http_response_code(404); echo "Missing course or chapter ID"; exit; }

        $pdo = DB::pdo();
        $data = $this->getCourse($cid);
        $course = $data['course']; $chapters = $data['chapters'];
        $ch = $pdo->prepare("SELECT * FROM chapters WHERE id=? AND course_id=?");
        $ch->execute([$chid,$cid]); $chapter = $ch->fetch();
        if(!$chapter){ http_response_code(404); echo "Chapter not found"; exit; }

        $vst = $pdo->prepare("SELECT * FROM chapter_videos WHERE chapter_id=? AND is_active=1 ORDER BY ".DB::firstExistingColumn('chapter_videos',['position','id']).", id");
        $vst->execute([$chid]); $videos = $vst->fetchAll();

        $title = "Chapter: ".$chapter['title'];
        ob_start(); include __DIR__."/../View/learn/chapter_player.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function mark(){
        H::requireLogin(); H::verifyCsrf();
        $uid = intval($_SESSION['user']['id'] ?? 0);
        $course = intval($_POST['course_id'] ?? 0);
        $chapter = intval($_POST['chapter_id'] ?? 0);
        $video = strval($_POST['video_id'] ?? '');
        $pdo = DB::pdo();
        $st = $pdo->prepare("INSERT INTO course_progress(user_id,course_id,chapter_id,video_id,updated_at) VALUES (?,?,?,?,NOW())
                             ON DUPLICATE KEY UPDATE chapter_id=VALUES(chapter_id), video_id=VALUES(video_id), updated_at=NOW()");
        $st->execute([$uid,$course,$chapter,$video]);
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
    }
}
