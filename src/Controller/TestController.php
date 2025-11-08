<?php
// src/Controller/TestController.php
declare(strict_types=1);
namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;
use Service\DeepseekService;

class TestController {
    public function loadTest(int $testId, bool $allowInactive=false): array {
        $pdo = DB::pdo();
        $test = $pdo->prepare("SELECT * FROM tests WHERE id=? AND (is_active=1 OR ?=1)");
        $test->execute([$testId, $allowInactive?1:0]);
        $t = $test->fetch();
        if(!$t) { http_response_code(404); echo "Test not found"; exit; }

        $sstmt = $pdo->prepare("SELECT * FROM sections WHERE test_id=? ORDER BY ".\Core\Database::firstExistingColumn('sections',['display_order','position','id']).", id");
        $sstmt->execute([$testId]);
        $sections = $sstmt->fetchAll();
        if(!$sections){ return ['test'=>$t, 'sections'=>[]]; }

        $secIds = array_map('intval', array_column($sections,'id'));
        $qstmt = $pdo->prepare(
            "SELECT q.*, qt.slug AS type_slug
             FROM questions q
             JOIN question_types qt ON qt.id=q.type_id
             WHERE q.section_id IN (".implode(',', $secIds).")
             ORDER BY ".\Core\Database::firstExistingColumn('questions',['display_order','position','id']).", id"
        );
        $qstmt->execute();
        $qs = $qstmt->fetchAll();

        $options = [];
        if($qs){
            $qids = array_map('intval', array_column($qs,'id'));
            $ostmt = $pdo->query("SELECT * FROM options WHERE question_id IN (".implode(',', $qids).") ORDER BY id");
            $options = $ostmt->fetchAll();
        }

        $secMap = [];
        foreach($sections as $s){ $s['questions']=[]; $secMap[intval($s['id'])] = $s; }
        $optByQ = [];
        foreach($options as $o){ $optByQ[intval($o['question_id'])][] = $o; }
        foreach($qs as $q){
            $qid = intval($q['id']);
            $q['options'] = $optByQ[$qid] ?? [];
            $secMap[intval($q['section_id'])]['questions'][] = $q;
        }
        return ['test'=>$t, 'sections'=>array_values($secMap)];
    }

    public function list() {
        H::requireLogin();
        $pdo = DB::pdo();
        $tests = $pdo->query("SELECT id,title,description FROM tests WHERE is_active=1 ORDER BY id DESC")->fetchAll();
        $title="Tests";
        ob_start(); include __DIR__."/../View/test/list.php"; $content=ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function start() {
        H::requireLogin();
        $tid = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $pdo->prepare("INSERT INTO assessment_runs(user_id,test_id,started_at) VALUES(?,?,NOW())")
            ->execute([$_SESSION['user']['id'], $tid]);
        $aid = intval($pdo->lastInsertId());
        H::redirect("?route=test_run&id=$aid");
    }

    public function resume() {
        H::requireLogin();
        $aid = intval($_GET['id'] ?? 0);
        H::redirect("?route=test_run&id=$aid");
    }

    public function run() {
        H::requireLogin();
        $aid = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $row = $pdo->prepare("SELECT * FROM assessment_runs WHERE id=? AND user_id=?");
        $row->execute([$aid, $_SESSION['user']['id']]);
        $attempt = $row->fetch();
        if(!$attempt) { http_response_code(404); echo "Attempt not found"; exit; }

        $data = $this->loadTest(intval($attempt['test_id']));

        $ans = $pdo->prepare("SELECT * FROM answers WHERE assessment_id=?");
        $ans->execute([$aid]);
        $answers = [];
        foreach($ans->fetchAll() as $a){ $answers[intval($a['question_id'])] = $a; }

        $title = "Test: ".($data['test']['title'] ?? '');
        ob_start(); include __DIR__."/../View/test/runner.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    // fixed save: accepts CSRF from header or body, but does not hard-fail if missing
    public function save() {
        H::requireLogin();
        header('Content-Type: application/json');

        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $token = strval($_POST['csrf_token'] ?? $_POST['csrf'] ?? '');
        $hdr   = strval($headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? '');
        if(!$token && $hdr){ $_POST['csrf_token'] = $hdr; $token = $hdr; }
        // optional CSRF check, do not exit on failure to avoid HTML in AJAX
        $sessionTok = strval($_SESSION['csrf_token'] ?? '');
        if($sessionTok && $token && !hash_equals($sessionTok, $token)){
            http_response_code(419);
            echo json_encode(['ok'=>false,'error'=>'csrf_mismatch']); return;
        }

        $aid  = intval($_POST['assessment_id'] ?? 0);
        $qid  = intval($_POST['question_id'] ?? 0);
        $type = strval($_POST['type'] ?? '');

        if($aid<=0 || $qid<=0){
            http_response_code(400);
            echo json_encode(['ok'=>false,'error'=>'bad_params']); return;
        }

        try{
            $pdo = DB::pdo();

            $own = $pdo->prepare("SELECT id, test_id FROM assessment_runs WHERE id=? AND user_id=?");
            $own->execute([$aid, $_SESSION['user']['id']]);
            $run = $own->fetch();
            if(!$run){ http_response_code(403); echo json_encode(['ok'=>false,'error'=>'not_owner']); return; }

            $chk = $pdo->prepare("SELECT q.id FROM questions q JOIN sections s ON s.id=q.section_id WHERE q.id=? AND s.test_id=?");
            $chk->execute([$qid, intval($run['test_id'])]);
            if(!$chk->fetch()){ http_response_code(400); echo json_encode(['ok'=>false,'error'=>'bad_question']); return; }

            $answer_text = null;
            $option_id = null;

            if ($type === 'short_text' || $type === 'long_text') {
                $answer_text = trim(strval($_POST['answer'] ?? ''));
            } elseif ($type === 'multi_choice') {
                $vals = $_POST['answer'] ?? [];
                if (!is_array($vals)) $vals = [$vals];
                $vals = array_map('intval', $vals);
                $vals = array_values(array_filter($vals, fn($v)=>$v>0));
                $option_id = implode(',', $vals);
            } else {
                $val = strval($_POST['answer'] ?? '');
                $option_id = ctype_digit($val) ? $val : '';
            }

            $sel = $pdo->prepare("SELECT id FROM answers WHERE assessment_id=? AND question_id=?");
            $sel->execute([$aid, $qid]);
            if($sel->fetch()){
                $pdo->prepare("UPDATE answers SET option_id=?, answer_text=? WHERE assessment_id=? AND question_id=?")
                    ->execute([$option_id, $answer_text, $aid, $qid]);
            } else {
                $pdo->prepare("INSERT INTO answers(assessment_id,question_id,option_id,answer_text) VALUES(?,?,?,?)")
                    ->execute([$aid, $qid, $option_id, $answer_text]);
            }

            echo json_encode(['ok'=>true]); return;
        } catch(\Throwable $e){
            http_response_code(500);
            echo json_encode(['ok'=>false,'error'=>'server','message'=>$e->getMessage()]); return;
        }
    }

    private function computeBaselineScores(int $assessmentId): array {
        $pdo = DB::pdo();
        $run = $pdo->prepare("SELECT * FROM assessment_runs WHERE id=?");
        $run->execute([$assessmentId]);
        $ar = $run->fetch();
        $data = $this->loadTest(intval($ar['test_id']));

        $ans = $pdo->prepare("SELECT * FROM answers WHERE assessment_id=?");
        $ans->execute([$assessmentId]);
        $answers = [];
        foreach($ans->fetchAll() as $a){ $answers[intval($a['question_id'])] = $a; }

        $sectionsOut = []; $overall = 0;
        foreach($data['sections'] as $s){
            $secWeight = floatval($s['weight_pct']);
            $qs = $s['questions'];
            $qWeightSum = max(0.0001, array_sum(array_map(fn($q)=>floatval($q['weight_pct']), $qs)));
            $secScore = 0;
            foreach($qs as $q){
                $qw = floatval($q['weight_pct']) / $qWeightSum;
                $a = $answers[intval($q['id'])] ?? null;
                $qScore = 0.0;
                if($q['type_slug']==='likert' || $q['type_slug']==='single_choice' || $q['type_slug']==='multi_choice'){
                    $opts = $q['options'] ?? [];
                    $maxVal = 0.0; foreach($opts as $o){ $maxVal = max($maxVal, floatval($o['value_numeric'] ?? 0)); }
                    if($a){
                        if($q['type_slug']==='multi_choice'){
                            $ids = array_filter(array_map('intval', explode(',', strval($a['option_id'] ?? ''))));
                            $vals=[];
                            foreach($opts as $o){ if(in_array(intval($o['id']), $ids, true)) $vals[] = floatval($o['value_numeric'] ?? 0); }
                            if($vals){ $avg = array_sum($vals)/count($vals); $qScore = $maxVal>0 ? ($avg/$maxVal)*100.0 : 0.0; }
                        } else {
                            $sel = intval($a['option_id'] ?? 0);
                            $val=0.0;
                            foreach($opts as $o){ if(intval($o['id'])===$sel) { $val = floatval($o['value_numeric'] ?? 0); break; } }
                            $qScore = $maxVal>0 ? ($val/$maxVal)*100.0 : 0.0;
                        }
                    }
                } else {
                    if($a && strval($a['answer_text'])!=='') $qScore = 50.0;
                }
                $secScore += $qw * $qScore;
            }
            $sectionsOut[] = ['title'=>$s['title'], 'score'=>round($secScore,2), 'weight_pct'=>$secWeight];
        }
        $secWeightSum = max(0.0001, array_sum(array_map(fn($s)=>floatval($s['weight_pct']), $data['sections'])));
        foreach($sectionsOut as $sec){ $overall += ($sec['weight_pct']/$secWeightSum) * $sec['score']; }
        $out = ['overall'=>round($overall,2), 'sections'=>$sectionsOut];
        $pdo->prepare("UPDATE assessment_runs SET score_json=? WHERE id=?")->execute([json_encode($out), $assessmentId]);
        return $out;
    }

    public function finish() {
        H::requireLogin(); H::verifyCsrf();
        $aid = intval($_POST['assessment_id'] ?? 0);
        $pdo = DB::pdo();
        $row = $pdo->prepare("SELECT * FROM assessment_runs WHERE id=? AND user_id=?");
        $row->execute([$aid, $_SESSION['user']['id']]);
        $run = $row->fetch(); if(!$run){ http_response_code(404); echo "Attempt not found"; exit; }
        $pdo->prepare("UPDATE assessment_runs SET completed_at=NOW() WHERE id=?")->execute([$aid]);

        $baseline = $this->computeBaselineScores($aid);

        $load = $this->loadTest(intval($run['test_id']));
        $ans = $pdo->prepare("SELECT * FROM answers WHERE assessment_id=?");
        $ans->execute([$aid]);
        $answers = $ans->fetchAll();
        $ansMap = []; foreach($answers as $a){ $ansMap[strval($a['question_id'])] = $a; }

        $payload = [
            'test_title' => $load['test']['title'],
            'assessment_id' => $aid,
            'user_id' => intval($_SESSION['user']['id'] ?? 0),
            'baseline' => $baseline,
            'sections' => []
        ];
        foreach($load['sections'] as $s){
            $sec = ['title'=>$s['title'], 'weight_pct'=>floatval($s['weight_pct']), 'questions'=>[]];
            foreach($s['questions'] as $q){
                $qa = $ansMap[strval($q['id'])] ?? null;
                $entry = [
                    'id' => intval($q['id']),
                    'prompt' => $q['prompt'],
                    'type' => $q['type_slug'],
                    'weight_pct' => floatval($q['weight_pct']),
                    'options' => array_map(function($o){
                        return ['id'=>intval($o['id']),'label'=>$o['label'],'value'=>floatval($o['value_numeric'])];
                    }, $q['options'] ?? []),
                    'answer' => null
                ];
                if($qa){
                    if(in_array($q['type_slug'], ['short_text','long_text'])) $entry['answer'] = $qa['answer_text'];
                    elseif($q['type_slug']==='multi_choice') $entry['answer'] = array_filter(array_map('intval', explode(',', strval($qa['option_id'] ?? ''))));
                    else $entry['answer'] = intval($qa['option_id'] ?? 0);
                }
                $sec['questions'][] = $entry;
            }
            $payload['sections'][] = $sec;
        }

        $svc = new DeepseekService();
        $ai = $svc->scoreAssessment($payload);

        if($ai && isset($ai['overall_score'])){
            $pdo->prepare("INSERT INTO ai_results(assessment_id,overall_score,result_json) VALUES(?,?,?)
                           ON DUPLICATE KEY UPDATE overall_score=VALUES(overall_score), result_json=VALUES(result_json)")
                ->execute([$aid, intval($ai['overall_score']), json_encode($ai, JSON_UNESCAPED_UNICODE)]);
            $summary = $ai['summary'] ?? (is_array($ai['recommendations']??null) ? implode('; ', array_slice($ai['recommendations'],0,3)) : null);
            if($summary){
                $pdo->prepare("UPDATE assessment_runs SET deepseek_summary=? WHERE id=?")->execute([$summary, $aid]);
            }
        }

        H::redirect("?route=test_results&id=$aid");
    }

    public function results() {
        H::requireLogin();
        $aid = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $stmt = $pdo->prepare("SELECT ar.*, t.title AS test_title FROM assessment_runs ar JOIN tests t ON t.id=ar.test_id WHERE ar.id=? AND ar.user_id=?");
        $stmt->execute([$aid, $_SESSION['user']['id']]);
        $run = $stmt->fetch(); if(!$run){ http_response_code(404); echo "Not found"; exit; }

        $baseline = json_decode($run['score_json'] ?? 'null', true);
        $ai = $pdo->prepare("SELECT * FROM ai_results WHERE assessment_id=?"); $ai->execute([$aid]);
        $aiRow = $ai->fetch();
        $aiResult = $aiRow ? json_decode($aiRow['result_json'] ?: 'null', true) : null;

        $cstmt = $pdo->prepare("SELECT AVG(ai.overall_score) avg_overall
                                FROM assessment_runs ar LEFT JOIN ai_results ai ON ai.assessment_id=ar.id
                                WHERE ar.test_id=? AND ar.completed_at IS NOT NULL");
        $cstmt->execute([$run['test_id']]);
        $cohort = $cstmt->fetch();

        $title = "Results";
        ob_start(); include __DIR__."/../View/test/results.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function deleteAttempt(){
        H::requireLogin();
        $id = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $st = $pdo->prepare("SELECT id FROM assessment_runs WHERE id=? AND user_id=?");
        $st->execute([$id, $_SESSION['user']['id']]);
        if(!$st->fetch()){ H::redirect('?route=dashboard'); }
        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM deepseek_chats WHERE assessment_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM answers WHERE assessment_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM ai_results WHERE assessment_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM assessment_runs WHERE id=?")->execute([$id]);
            $pdo->commit();
        } catch(\Throwable $e){ $pdo->rollBack(); }
        H::redirect('?route=dashboard');
    }
}
