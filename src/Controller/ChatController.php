<?php
// src/Controller/ChatController.php
declare(strict_types=1);
namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;
use Service\DeepseekService;

class ChatController {
    public function index(){
        H::requireLogin();
        $aid = intval($_GET['attempt_id'] ?? 0);
        $pdo = DB::pdo();
        $st = $pdo->prepare("SELECT ar.*, t.title AS test_title FROM assessment_runs ar JOIN tests t ON t.id=ar.test_id WHERE ar.id=? AND ar.user_id=?");
        $st->execute([$aid, $_SESSION['user']['id']]);
        $run = $st->fetch(); if(!$run){ http_response_code(404); echo "Not found"; exit; }

        $ai = $pdo->prepare("SELECT * FROM ai_results WHERE assessment_id=?"); $ai->execute([$aid]);
        $aiRow = $ai->fetch();
        $aiResult = $aiRow ? json_decode($aiRow['result_json'] ?: 'null', true) : null;

        $msgs = $pdo->prepare("SELECT role, message, created_at FROM deepseek_chats WHERE assessment_id=? ORDER BY id ASC");
        $msgs->execute([$aid]);
        $messages = $msgs->fetchAll();

        $title = "AI Coach — ".$run['test_title'];
        ob_start(); include __DIR__."/../View/chat/index.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function send(){
        H::requireLogin(); H::verifyCsrf();
        $aid = intval($_POST['assessment_id'] ?? 0);
        $msg = trim($_POST['message'] ?? '');
        if(!$msg){ header('Content-Type: application/json'); echo json_encode(['ok'=>false]); return; }
        $pdo = DB::pdo();
        $st = $pdo->prepare("SELECT ar.*, t.title AS test_title FROM assessment_runs ar JOIN tests t ON t.id=ar.test_id WHERE ar.id=? AND ar.user_id=?");
        $st->execute([$aid, $_SESSION['user']['id']]);
        $run = $st->fetch(); if(!$run){ header('Content-Type: application/json'); echo json_encode(['ok'=>false]); return; }

        // Save user message
        $pdo->prepare("INSERT INTO deepseek_chats(assessment_id,role,message) VALUES(?, 'user', ?)")->execute([$aid, $msg]);

        // Build context
        $ai = $pdo->prepare("SELECT result_json FROM ai_results WHERE assessment_id=?"); $ai->execute([$aid]);
        $aiRow = $ai->fetch();
        $summary = $aiRow ? json_decode($aiRow['result_json'] ?: 'null', true) : null;

        $svc = new DeepseekService();
        $assistant = $svc->coachChat($run, $summary, $this->loadRecentMessages($pdo, $aid));

        $pdo->prepare("INSERT INTO deepseek_chats(assessment_id,role,message) VALUES(?, 'assistant', ?)")->execute([$aid, $assistant ?? '']);
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
    }

    private function loadRecentMessages(\PDO $pdo, int $aid): array {
        $msgs = $pdo->prepare("SELECT role,message FROM deepseek_chats WHERE assessment_id=? ORDER BY id DESC LIMIT 10");
        $msgs->execute([$aid]);
        $rows = array_reverse($msgs->fetchAll());
        return $rows ?: [];
    }
}
