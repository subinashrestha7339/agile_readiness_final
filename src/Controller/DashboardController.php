<?php
// src/Controller/DashboardController.php
declare(strict_types=1);
namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;

class DashboardController {
    public function index() {
        H::requireLogin();
        $pdo = DB::pdo();
        $uid = intval($_SESSION['user']['id'] ?? 0);

        // Tests available
        $tests = $pdo->query("SELECT id,title,description FROM tests WHERE is_active=1 ORDER BY id DESC LIMIT 10")->fetchAll();

        // Courses
        $courses = $pdo->query("SELECT id,title,description FROM courses WHERE is_published=1 ORDER BY id DESC LIMIT 10")->fetchAll();

        // Attempts
        $stmt = $pdo->prepare("SELECT ar.id, t.title, ar.started_at, ar.completed_at, ai.overall_score
                               FROM assessment_runs ar
                               JOIN tests t ON t.id=ar.test_id
                               LEFT JOIN ai_results ai ON ai.assessment_id=ar.id
                               WHERE ar.user_id=? ORDER BY ar.id DESC LIMIT 20");
        $stmt->execute([$uid]);
        $attempts = $stmt->fetchAll();

        $title = "Dashboard";
        ob_start(); include __DIR__."/../View/dashboard/index.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }
}
