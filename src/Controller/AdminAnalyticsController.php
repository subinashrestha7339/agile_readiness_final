<?php
// src/Controller/AdminAnalyticsController.php
declare(strict_types=1);
namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;

class AdminAnalyticsController {
    public function index() {
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $tests = $pdo->query("SELECT t.id, t.title, COUNT(ar.id) attempts, AVG(ai.overall_score) avg_ai
                              FROM tests t
                              LEFT JOIN assessment_runs ar ON ar.test_id=t.id AND ar.completed_at IS NOT NULL
                              LEFT JOIN ai_results ai ON ai.assessment_id=ar.id
                              GROUP BY t.id, t.title
                              ORDER BY t.id DESC")->fetchAll();

        $recent = $pdo->query("SELECT ar.id, u.email, t.title, ar.completed_at, ai.overall_score 
                               FROM assessment_runs ar
                               JOIN users u ON u.id=ar.user_id
                               JOIN tests t ON t.id=ar.test_id
                               LEFT JOIN ai_results ai ON ai.assessment_id=ar.id
                               WHERE ar.completed_at IS NOT NULL
                               ORDER BY ar.completed_at DESC LIMIT 20")->fetchAll();

        $title = "Admin Analytics";
        ob_start(); include __DIR__."/../View/admin/analytics/index.php"; $content=ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    private function csvHeaders(string $name){
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$name.'"');
    }

    public function exportAttempts(){
        H::requireLogin(); H::requireAdmin();
        $this->csvHeaders('attempts.csv');
        $pdo = DB::pdo();
        $out = fopen('php://output','w');
        fputcsv($out, ['attempt_id','user_id','test_id','started_at','completed_at','overall_score','score_json']);
        $q = $pdo->query("SELECT ar.id, ar.user_id, ar.test_id, ar.started_at, ar.completed_at, ai.overall_score, ar.score_json
                          FROM assessment_runs ar
                          LEFT JOIN ai_results ai ON ai.assessment_id=ar.id
                          ORDER BY ar.id DESC");
        while($r=$q->fetch()){ fputcsv($out, [$r['id'],$r['user_id'],$r['test_id'],$r['started_at'],$r['completed_at'],$r['overall_score'],$r['score_json']]); }
        exit;
    }

    public function exportAnswers(){
        H::requireLogin(); H::requireAdmin();
        $this->csvHeaders('answers.csv');
        $pdo = DB::pdo();
        $out = fopen('php://output','w');
        fputcsv($out, ['attempt_id','question_id','type','option_id','answer_text']);
        $q = $pdo->query("SELECT a.assessment_id, a.question_id, qt.slug AS type_slug, a.option_id, a.answer_text
                          FROM answers a JOIN questions q ON q.id=a.question_id JOIN question_types qt ON qt.id=q.type_id
                          ORDER BY a.assessment_id DESC, a.question_id");
        while($r=$q->fetch()){ fputcsv($out, [$r['assessment_id'],$r['question_id'],$r['type_slug'],$r['option_id'],$r['answer_text']]); }
        exit;
    }
}
