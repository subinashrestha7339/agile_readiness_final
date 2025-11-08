<?php
// src/Controller/AdminTestController.php
declare(strict_types=1);
namespace Controller;

use Core\Helpers as H;
use Core\Database as DB;

class AdminTestController {

    public function edit(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $id = intval($_GET['id'] ?? 0);

        if(H::isPost()){
            H::verifyCsrf();
            $title  = trim($_POST['title'] ?? '');
            $desc   = trim($_POST['description'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;

            if($id){
                $pdo->prepare("UPDATE tests SET title=?, description=?, is_active=? WHERE id=?")
                    ->execute([$title,$desc,$active,$id]);
            } else {
                $pdo->prepare("INSERT INTO tests(title,description,is_active) VALUES(?,?,?)")
                    ->execute([$title,$desc,$active]);
                $id = intval($pdo->lastInsertId());
            }

            // rebuild structure if builder payload posted
            if(isset($_POST['state_json']) || isset($_POST['payload'])){
                $payload  = json_decode(strval($_POST['state_json'] ?? $_POST['payload'] ?? ''), true) ?? [];
                $sections = $payload['sections'] ?? [];

                $pdo->beginTransaction();
                // wipe existing descendants
                $pdo->prepare("DELETE FROM options WHERE question_id IN (SELECT id FROM questions WHERE section_id IN (SELECT id FROM sections WHERE test_id=?))")->execute([$id]);
                $pdo->prepare("DELETE FROM questions WHERE section_id IN (SELECT id FROM sections WHERE test_id=?)")->execute([$id]);
                $pdo->prepare("DELETE FROM sections WHERE test_id=?")->execute([$id]);

                $order = 1;
                foreach($sections as $s){
                    // never let fallback be 'id' in INSERT list
                    $secOrderCol = \Core\Database::firstExistingColumn('sections', ['display_order','position']);
                    $insertSecWithOrder = ($secOrderCol && $secOrderCol !== 'id');

                    if($insertSecWithOrder){
                        $sqlSec = "INSERT INTO sections(test_id,title,weight_pct,{$secOrderCol}) VALUES(?,?,?,?)";
                        $secParams = [
                            $id,
                            strval($s['title'] ?? ''),
                            floatval($s['weight_pct'] ?? 0),
                            $order++
                        ];
                    } else {
                        $sqlSec = "INSERT INTO sections(test_id,title,weight_pct) VALUES(?,?,?)";
                        $secParams = [
                            $id,
                            strval($s['title'] ?? ''),
                            floatval($s['weight_pct'] ?? 0)
                        ];
                    }
                    $pdo->prepare($sqlSec)->execute($secParams);
                    $sid = intval($pdo->lastInsertId());

                    $qorder = 1;
                    foreach(($s['questions'] ?? []) as $q){
                        $type_id = intval($q['type_id'] ?? 2);
                        $meta = [];
                        if($type_id===1){
                            $meta['likert_max'] = intval($q['likert_max'] ?? 5);
                            $meta['anchors']    = $q['anchors'] ?? [];
                            if (!empty($q['anchors_values']) && is_array($q['anchors_values'])) {
                                $meta['anchors_values'] = array_values(array_map('floatval', $q['anchors_values']));
                            }
                        } else if($type_id===4 || $type_id===5){
                            if(!empty($q['expected_keywords'])) $meta['expected_keywords'] = $q['expected_keywords'];
                        }

                        $qOrderCol = \Core\Database::firstExistingColumn('questions', ['display_order','position']);
                        $insertQWithOrder = ($qOrderCol && $qOrderCol !== 'id');

                        if($insertQWithOrder){
                            $sqlQ = "INSERT INTO questions(section_id,prompt,type_id,weight_pct,metadata_json,{$qOrderCol}) VALUES(?,?,?,?,?,?)";
                            $qParams = [
                                $sid,
                                strval($q['prompt'] ?? ''),
                                $type_id,
                                floatval($q['weight_pct'] ?? 0),
                                json_encode($meta),
                                $qorder++
                            ];
                        } else {
                            $sqlQ = "INSERT INTO questions(section_id,prompt,type_id,weight_pct,metadata_json) VALUES(?,?,?,?,?)";
                            $qParams = [
                                $sid,
                                strval($q['prompt'] ?? ''),
                                $type_id,
                                floatval($q['weight_pct'] ?? 0),
                                json_encode($meta)
                            ];
                        }
                        $pdo->prepare($sqlQ)->execute($qParams);
                        $qid = intval($pdo->lastInsertId());

                        if($type_id===1){
                            $max = intval($meta['likert_max'] ?? 5);
                            if($max<3) $max=3;
                            if($max>7) $max=7;

                            $anchors  = $meta['anchors'] ?? [];
                            $weights  = $meta['anchors_values'] ?? null;

                            for($k=1; $k<=$max; $k++){
                                $label = isset($anchors[$k-1]) && $anchors[$k-1] ? $anchors[$k-1] : strval($k);
                                $val   = is_array($weights) && isset($weights[$k-1]) ? floatval($weights[$k-1]) : floatval($k);
                                $pdo->prepare("INSERT INTO options(question_id,label,value_numeric) VALUES(?,?,?)")
                                    ->execute([$qid, $label, $val]);
                            }
                        }

                        if($type_id===2 || $type_id===3){
                            foreach(($q['options'] ?? []) as $op){
                                $pdo->prepare("INSERT INTO options(question_id,label,value_numeric) VALUES(?,?,?)")
                                    ->execute([$qid, strval($op['label'] ?? ''), floatval($op['value_numeric'] ?? 0)]);
                            }
                        }
                    }
                }
                $pdo->commit();
            }

            H::redirect("?route=admin_tests");
        }

        // GET
        $test = null;
        $init = ['sections'=>[]];

        if($id){
            $st = $pdo->prepare("SELECT * FROM tests WHERE id=?");
            $st->execute([$id]); $test = $st->fetch();

            $secs = $pdo->prepare("SELECT * FROM sections WHERE test_id=? ORDER BY ".\Core\Database::firstExistingColumn('sections',['display_order','position','id']).", id");
            $secs->execute([$id]); $sections = $secs->fetchAll();

            foreach($sections as $s){
                $qst = $pdo->prepare("SELECT * FROM questions WHERE section_id=? ORDER BY ".\Core\Database::firstExistingColumn('questions',['display_order','position','id']).", id");
                $qst->execute([intval($s['id'])]); $qs = $qst->fetchAll();

                $sec = [
                    'title'      => $s['title'],
                    'weight_pct' => floatval($s['weight_pct']),
                    'questions'  => []
                ];

                foreach($qs as $q){
                    $row = [
                        'prompt'     => $q['prompt'],
                        'type_id'    => intval($q['type_id']),
                        'weight_pct' => floatval($q['weight_pct'])
                    ];
                    $meta = json_decode($q['metadata_json'] ?? '[]', true) ?? [];

                    if($row['type_id']===1){
                        $row['likert_max']     = intval($meta['likert_max'] ?? 5);
                        $row['anchors']        = $meta['anchors'] ?? [];
                        $row['anchors_values'] = $meta['anchors_values'] ?? [];
                    } else if($row['type_id']===4 || $row['type_id']===5){
                        $row['expected_keywords'] = $meta['expected_keywords'] ?? '';
                    }

                    if($row['type_id']===2 || $row['type_id']===3){
                        $ops = $pdo->prepare("SELECT label,value_numeric FROM options WHERE question_id=? ORDER BY id");
                        $ops->execute([intval($q['id'])]);
                        $row['options'] = $ops->fetchAll();
                    }

                    $sec['questions'][] = $row;
                }

                $init['sections'][] = $sec;
            }
        }

        $types = $pdo->query("SELECT id,slug FROM question_types ORDER BY id")->fetchAll();
        $title = $id ? "Edit Test" : "Create Test";
        ob_start(); include __DIR__."/../View/admin/test/test_builder.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function sections(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $tid = intval($_GET['test_id'] ?? 0);
        $t = $pdo->prepare("SELECT * FROM tests WHERE id=?"); $t->execute([$tid]); $test = $t->fetch();
        if(!$test){ http_response_code(404); echo "Test not found"; exit; }
        $secs = $pdo->prepare("SELECT * FROM sections WHERE test_id=? ORDER BY ".\Core\Database::firstExistingColumn('sections',['display_order','position','id']).", id");
        $secs->execute([$tid]); $sections = $secs->fetchAll();
        $title = "Sections, ".$test['title'];
        ob_start(); include __DIR__."/../View/admin/test/sections.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function section_edit(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $tid = intval($_GET['test_id'] ?? 0);
        $id  = intval($_GET['id'] ?? 0);
        if(H::isPost()){
            H::verifyCsrf();
            $title = trim($_POST['title'] ?? '');
            $weight = floatval($_POST['weight_pct'] ?? 0);
            $order = intval($_POST['display_order'] ?? 0);
            if($id){
                $pdo->prepare("UPDATE sections SET title=?, weight_pct=?, display_order=? WHERE id=?")->execute([$title,$weight,$order,$id]);
            } else {
                // safe insert without id
                $col = \Core\Database::firstExistingColumn('sections',['display_order','position']);
                if($col && $col!=='id'){
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct,{$col}) VALUES(?,?,?,?)")->execute([$tid,$title,$weight,$order]);
                } else {
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct) VALUES(?,?,?)")->execute([$tid,$title,$weight]);
                }
            }
            H::redirect("?route=admin_sections&test_id=".$tid);
        }
        $section = null;
        if($id){
            $st = $pdo->prepare("SELECT * FROM sections WHERE id=?"); $st->execute([$id]); $section = $st->fetch();
        }
        $title = $id ? "Edit Section" : "Add Section";
        ob_start(); include __DIR__."/../View/admin/test/section_form.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function section_delete(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $tid = intval($_GET['test_id'] ?? 0);
        $id  = intval($_GET['id'] ?? 0);
        $pdo->prepare("DELETE FROM sections WHERE id=?")->execute([$id]);
        H::redirect("?route=admin_sections&test_id=".$tid);
    }

    public function questions(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $sid = intval($_GET['section_id'] ?? 0);
        $sec = $pdo->prepare("SELECT s.*, t.title AS test_title FROM sections s JOIN tests t ON t.id=s.test_id WHERE s.id=?");
        $sec->execute([$sid]); $section = $sec->fetch(); if(!$section){ http_response_code(404); echo "Section not found"; exit; }
        $qs = $pdo->prepare("SELECT q.*, qt.slug AS type_slug FROM questions q JOIN question_types qt ON qt.id=q.type_id WHERE q.section_id=? ORDER BY q.id");
        $qs->execute([$sid]); $questions = $qs->fetchAll();
        $title = "Questions, ".$section['title']." (".$section['test_title'].")";
        ob_start(); include __DIR__."/../View/admin/test/questions.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function question_edit(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $sid = intval($_GET['section_id'] ?? 0);
        $id  = intval($_GET['id'] ?? 0);
        $types = $pdo->query("SELECT id,slug FROM question_types ORDER BY id")->fetchAll();
        if(H::isPost()){
            H::verifyCsrf();
            $prompt = trim($_POST['prompt'] ?? '');
            $type_id = intval($_POST['type_id'] ?? 0);
            $weight = floatval($_POST['weight_pct'] ?? 0);
            if($id){
                $pdo->prepare("UPDATE questions SET prompt=?, type_id=?, weight_pct=? WHERE id=?")->execute([$prompt,$type_id,$weight,$id]);
            } else {
                $col = \Core\Database::firstExistingColumn('questions',['display_order','position']);
                if($col && $col!=='id'){
                    $pdo->prepare("INSERT INTO questions(section_id,prompt,type_id,weight_pct,{$col}) VALUES(?,?,?,?,?)")->execute([$sid,$prompt,$type_id,$weight,0]);
                } else {
                    $pdo->prepare("INSERT INTO questions(section_id,prompt,type_id,weight_pct) VALUES(?,?,?,?)")->execute([$sid,$prompt,$type_id,$weight]);
                }
                $id = intval($pdo->lastInsertId());
            }
            H::redirect("?route=admin_questions&section_id=".$sid);
        }
        $q = null;
        if($id){ $st = $pdo->prepare("SELECT * FROM questions WHERE id=?"); $st->execute([$id]); $q = $st->fetch(); }
        $title = $id ? "Edit Question" : "Add Question";
        ob_start(); include __DIR__."/../View/admin/test/question_form.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function options(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $qid = intval($_GET['question_id'] ?? 0);
        $q = $pdo->prepare("SELECT q.*, s.title AS section_title FROM questions q JOIN sections s ON s.id=q.section_id WHERE q.id=?");
        $q->execute([$qid]); $question = $q->fetch(); if(!$question){ http_response_code(404); echo "Question not found"; exit; }
        $opts = $pdo->prepare("SELECT * FROM options WHERE question_id=? ORDER BY id");
        $opts->execute([$qid]); $options = $opts->fetchAll();
        $title = "Options, ".$question['prompt'];
        ob_start(); include __DIR__."/../View/admin/test/options.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function option_edit(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $qid = intval($_GET['question_id'] ?? 0);
        $id  = intval($_GET['id'] ?? 0);
        if(H::isPost()){
            H::verifyCsrf();
            $label = trim($_POST['label'] ?? '');
            $val = floatval($_POST['value_numeric'] ?? 0);
            if($id){
                $pdo->prepare("UPDATE options SET label=?, value_numeric=? WHERE id=?")->execute([$label,$val,$id]);
            } else {
                $pdo->prepare("INSERT INTO options(question_id,label,value_numeric) VALUES(?,?,?)")->execute([$qid,$label,$val]);
            }
            H::redirect("?route=admin_options&question_id=".$qid);
        }
        $opt = null;
        if($id){ $st = $pdo->prepare("SELECT * FROM options WHERE id=?"); $st->execute([$id]); $opt=$st->fetch(); }
        $title = $id ? "Edit Option" : "Add Option";
        ob_start(); include __DIR__."/../View/admin/test/option_form.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function delete(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $id = intval($_GET['id'] ?? 0);
        $st = $pdo->prepare("SELECT is_active FROM tests WHERE id=?");
        $st->execute([$id]); $row = $st->fetch();
        if(!$row){ H::redirect("?route=admin_tests"); return; }
        if(intval($row['is_active']) === 1){
            H::redirect("?route=admin_tests"); return;
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM options WHERE question_id IN (SELECT id FROM questions WHERE section_id IN (SELECT id FROM sections WHERE test_id=?))")->execute([$id]);
            $pdo->prepare("DELETE FROM questions WHERE section_id IN (SELECT id FROM sections WHERE test_id=?)")->execute([$id]);
            $pdo->prepare("DELETE FROM sections WHERE test_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM tests WHERE id=?")->execute([$id]);
            $pdo->commit();
        } catch(\Throwable $e){
            $pdo->rollBack();
        }
        H::redirect("?route=admin_tests");
    }

    public function index(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $q = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? 'all';

        $sql = "SELECT t.* FROM tests t WHERE 1";
        $params = [];
        if($q!==''){
            $sql .= " AND (t.title LIKE ? OR t.description LIKE ?)";
            $params[] = "%$q%"; $params[]="%$q%";
        }
        if($status==='active'){ $sql .= " AND t.is_active=1"; }
        if($status==='archived'){ $sql .= " AND t.is_active=0"; }
        $sql .= " ORDER BY t.id DESC";

        $stmt = $pdo->prepare($sql); $stmt->execute($params); $tests = $stmt->fetchAll();
        $stats = $this->countStats();

        $title = "Manage Tests";
        ob_start(); include __DIR__."/../View/admin/test/tests_advanced.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function duplicate(){
        H::requireLogin(); H::requireAdmin();
        $id = intval($_GET['id'] ?? 0);
        $new = $this->duplicateTest($id);
        H::redirect("?route=admin_test_edit&id=".$new);
    }

    public function archive(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $id = intval($_GET['id'] ?? 0);
        $pdo->prepare("UPDATE tests SET is_active=0 WHERE id=?")->execute([$id]);
        H::redirect("?route=admin_tests");
    }

    public function restore(){
        H::requireLogin(); H::requireAdmin();
        $pdo = DB::pdo();
        $id = intval($_GET['id'] ?? 0);
        $pdo->prepare("UPDATE tests SET is_active=1 WHERE id=?")->execute([$id]);
        H::redirect("?route=admin_tests");
    }

    public function preview(){
        H::requireLogin(); H::requireAdmin();
        $tid = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $test = $pdo->prepare("SELECT * FROM tests WHERE id=?"); $test->execute([$tid]); $t=$test->fetch();
        if(!$t){ http_response_code(404); echo "Test not found"; exit; }
        $data = (new \Controller\TestController())->loadTest($tid, true);
        $title = "Preview, ".$t['title'];
        $attempt = ['id'=>0];
        $answers = [];
        ob_start(); include __DIR__."/../View/admin/test/preview_runner.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function export(){
        H::requireLogin(); H::requireAdmin();
        $id = intval($_GET['id'] ?? 0);
        $pdo = DB::pdo();
        $test = $pdo->prepare("SELECT * FROM tests WHERE id=?"); $test->execute([$id]); $t=$test->fetch();
        if(!$t){ http_response_code(404); echo "Not found"; exit; }
        $secs = $pdo->prepare("SELECT * FROM sections WHERE test_id=? ORDER BY ".\Core\Database::firstExistingColumn('sections',['display_order','position','id']).", id");
        $secs->execute([$id]); $sections=$secs->fetchAll();
        $out = ['schema'=>'v1','test'=>$t,'sections'=>[]];
        foreach($sections as $s){
            $qs = $pdo->prepare("SELECT * FROM questions WHERE section_id=? ORDER BY id"); $qs->execute([$s['id']]); $questions=$qs->fetchAll();
            $sec = $s; $sec['questions']=[];
            foreach($questions as $q){
                $opts = $pdo->prepare("SELECT * FROM options WHERE question_id=? ORDER BY id"); $opts->execute([$q['id']]); $options=$opts->fetchAll();
                $qq = $q; $qq['options']=$options; $sec['questions'][]=$qq;
            }
            $out['sections'][] = $sec;
        }
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="test-'.$id.'.json"');
        echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function import(){
        H::requireLogin(); H::requireAdmin();
        if(!H::isPost()){
            $title = "Import Test JSON";
            ob_start(); include __DIR__."/../View/admin/test/import.php"; $content = ob_get_clean();
            include __DIR__."/../View/layout.php"; return;
        }
        H::verifyCsrf();
        if(empty($_FILES['json_file']['tmp_name'])){ echo "No file"; return; }
        $payload = json_decode(file_get_contents($_FILES['json_file']['tmp_name']), true);
        if(!$payload || ($payload['schema'] ?? '')!=='v1'){ echo "Invalid schema"; return; }
        $pdo = DB::pdo(); $pdo->beginTransaction();
        try {
            $t = $payload['test'];
            $pdo->prepare("INSERT INTO tests(title,description,is_active,created_by) VALUES(?,?,?,?)")
                ->execute([$t['title'].' (Imported)', $t['description'], 0, $_SESSION['user']['id'] ?? null]);
            $newTid = intval($pdo->lastInsertId());

            foreach($payload['sections'] as $s){
                $secOrderCol = \Core\Database::firstExistingColumn('sections', ['display_order','position']);
                $insertSecWithOrder = ($secOrderCol && $secOrderCol !== 'id');
                if($insertSecWithOrder){
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct,{$secOrderCol}) VALUES(?,?,?,?)")
                        ->execute([$newTid,$s['title'],$s['weight_pct'],$s['display_order'] ?? 0]);
                } else {
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct) VALUES(?,?,?)")
                        ->execute([$newTid,$s['title'],$s['weight_pct']]);
                }
                $newSid = intval($pdo->lastInsertId());

                foreach($s['questions'] as $q){
                    $qOrderCol = \Core\Database::firstExistingColumn('questions', ['display_order','position']);
                    $insertQWithOrder = ($qOrderCol && $qOrderCol !== 'id');

                    if($insertQWithOrder){
                        $pdo->prepare("INSERT INTO questions(section_id,type_id,prompt,weight_pct,metadata_json,{$qOrderCol}) VALUES(?,?,?,?,?,?)")
                            ->execute([$newSid,$q['type_id'],$q['prompt'],$q['weight_pct'],$q['metadata_json'] ?? '{}',$q['display_order'] ?? 0]);
                    } else {
                        $pdo->prepare("INSERT INTO questions(section_id,type_id,prompt,weight_pct,metadata_json) VALUES(?,?,?,?,?)")
                            ->execute([$newSid,$q['type_id'],$q['prompt'],$q['weight_pct'],$q['metadata_json'] ?? '{}']);
                    }
                    $newQid = intval($pdo->lastInsertId());
                    foreach($q['options'] as $o){
                        $pdo->prepare("INSERT INTO options(question_id,label,value_numeric) VALUES(?,?,?)")
                            ->execute([$newQid,$o['label'],$o['value_numeric']]);
                    }
                }
            }
            $pdo->commit();
            H::redirect("?route=admin_test_edit&id=".$newTid);
        } catch(\Throwable $e){
            $pdo->rollBack(); echo "Import failed: ".$e->getMessage();
        }
    }

    public function section_save_ajax(){
        H::requireLogin(); H::requireAdmin(); H::verifyCsrf();
        $pdo = DB::pdo();
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $weight = floatval($_POST['weight_pct'] ?? 0);
        $order = intval($_POST['display_order'] ?? 0);
        $pdo->prepare("UPDATE sections SET title=?, weight_pct=?, display_order=? WHERE id=?")->execute([$title,$weight,$order,$id]);
        $tst = $pdo->prepare("SELECT test_id FROM sections WHERE id=?"); $tst->execute([$id]); $tid = intval($tst->fetch()['test_id'] ?? 0);
        $v = $this->validateSections100($tid);
        header('Content-Type: application/json');
        if(!$v['ok']){ echo json_encode(['ok'=>false,'error'=>"Sections must sum to 100% (now {$v['sum']}%).",'fields'=>['weight_pct']]); }
        else { echo json_encode(['ok'=>true]); }
    }

    public function sections_reorder(){
        H::requireLogin(); H::requireAdmin(); H::verifyCsrf();
        $pdo = DB::pdo();
        $id = intval($_POST['id'] ?? 0);
        $dir= strval($_POST['dir'] ?? 'up');
        $row = $pdo->prepare("SELECT * FROM sections WHERE id=?"); $row->execute([$id]); $cur=$row->fetch();
        if(!$cur){ header('Content-Type: application/json'); echo json_encode(['ok'=>false]); return; }
        $cmp = $dir==='up' ? '<' : '>';
        $ord = $dir==='up' ? 'DESC' : 'ASC';
        $s = $pdo->prepare("SELECT * FROM sections WHERE test_id=? AND display_order $cmp ? ORDER BY display_order $ord LIMIT 1");
        $s->execute([$cur['test_id'],$cur['display_order']]);
        $swap = $s->fetch();
        if($swap){
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE sections SET display_order=? WHERE id=?")->execute([$swap['display_order'],$cur['id']]);
            $pdo->prepare("UPDATE sections SET display_order=? WHERE id=?")->execute([$cur['display_order'],$swap['id']]);
            $pdo->commit();
        }
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
    }

    public function questions_reorder(){
        H::requireLogin(); H::requireAdmin(); H::verifyCsrf();
        $pdo = DB::pdo();
        $id = intval($_POST['id'] ?? 0);
        $dir= strval($_POST['dir'] ?? 'up');
        $row = $pdo->prepare("SELECT * FROM questions WHERE id=?"); $row->execute([$id]); $cur=$row->fetch();
        if(!$cur){ header('Content-Type: application/json'); echo json_encode(['ok'=>false]); return; }
        $sec = intval($cur['section_id']);
        $q = $pdo->prepare("SELECT id, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.position')),'0') pos FROM questions WHERE section_id=? ORDER BY CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.position')),'0') AS UNSIGNED), id");
        $q->execute([$sec]); $rows = $q->fetchAll();
        $ids = array_map(function($r){ return intval($r['id']); }, $rows);
        $idx = array_search(intval($id), $ids);
        if($idx===false){ header('Content-Type: application/json'); echo json_encode(['ok'=>false]); return; }
        $swapIdx = $dir==='up' ? max(0,$idx-1) : min(count($ids)-1,$idx+1);
        if($swapIdx === $idx){ header('Content-Type: application/json'); echo json_encode(['ok'=>true]); return; }
        $a = $ids[$idx]; $b = $ids[$swapIdx];
        $pa = $pdo->prepare("SELECT COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.position')),'0') p FROM questions WHERE id=?"); $pa->execute([$a]); $posa = intval($pa->fetch()['p'] ?? 0);
        $pb = $pdo->prepare("SELECT COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.position')),'0') p FROM questions WHERE id=?"); $pb->execute([$b]); $posb = intval($pb->fetch()['p'] ?? 0);
        $upd = $pdo->prepare("UPDATE questions SET metadata_json=JSON_SET(COALESCE(metadata_json,'{}'),'$.position',?) WHERE id=?");
        $pdo->beginTransaction();
        $upd->execute([$posb, $a]);
        $upd->execute([$posa, $b]);
        $pdo->commit();
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
    }

    private function countStats(): array {
        $pdo = DB::pdo();
        $rows = $pdo->query("SELECT t.id,
            (SELECT COUNT(*) FROM sections s WHERE s.test_id=t.id) AS sec_count,
            (SELECT COUNT(*) FROM questions q WHERE q.section_id IN (SELECT id FROM sections WHERE test_id=t.id)) AS q_count
            FROM tests t")->fetchAll();
        $out = [];
        foreach($rows as $r){ $out[intval($r['id'])] = $r; }
        return $out;
    }

    private function duplicateTest(int $id): int {
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try{
            $t = $pdo->prepare("SELECT * FROM tests WHERE id=?"); $t->execute([$id]); $test = $t->fetch();
            if(!$test) throw new \Exception("Test not found");
            $pdo->prepare("INSERT INTO tests(title,description,is_active,created_by) VALUES(?,?,?,?)")
                ->execute([$test['title'].' (Copy)', $test['description'], 0, $_SESSION['user']['id'] ?? null]);
            $newTid = intval($pdo->lastInsertId());

            $secs = $pdo->prepare("SELECT * FROM sections WHERE test_id=? ORDER BY ".\Core\Database::firstExistingColumn('sections',['display_order','position','id']).", id");
            $secs->execute([$id]);
            while($s = $secs->fetch()){
                $secOrderCol = \Core\Database::firstExistingColumn('sections', ['display_order','position']);
                $insertSecWithOrder = ($secOrderCol && $secOrderCol !== 'id');
                if($insertSecWithOrder){
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct,{$secOrderCol}) VALUES(?,?,?,?)")
                        ->execute([$newTid,$s['title'],$s['weight_pct'],$s['display_order'] ?? 0]);
                } else {
                    $pdo->prepare("INSERT INTO sections(test_id,title,weight_pct) VALUES(?,?,?)")
                        ->execute([$newTid,$s['title'],$s['weight_pct']]);
                }
                $newSid = intval($pdo->lastInsertId());

                $qs = $pdo->prepare("SELECT * FROM questions WHERE section_id=? ORDER BY id");
                $qs->execute([$s['id']]);
                while($q = $qs->fetch()){
                    $qOrderCol = \Core\Database::firstExistingColumn('questions', ['display_order','position']);
                    $insertQWithOrder = ($qOrderCol && $qOrderCol !== 'id');
                    if($insertQWithOrder){
                        $pdo->prepare("INSERT INTO questions(section_id,type_id,prompt,weight_pct,metadata_json,{$qOrderCol}) VALUES(?,?,?,?,?,?)")
                            ->execute([$newSid,$q['type_id'],$q['prompt'],$q['weight_pct'],$q['metadata_json'],$q['display_order'] ?? 0]);
                    } else {
                        $pdo->prepare("INSERT INTO questions(section_id,type_id,prompt,weight_pct,metadata_json) VALUES(?,?,?,?,?)")
                            ->execute([$newSid,$q['type_id'],$q['prompt'],$q['weight_pct'],$q['metadata_json']]);
                    }
                    $newQid = intval($pdo->lastInsertId());

                    $os = $pdo->prepare("SELECT * FROM options WHERE question_id=? ORDER BY id");
                    $os->execute([$q['id']]);
                    while($o = $os->fetch()){
                        $pdo->prepare("INSERT INTO options(question_id,label,value_numeric) VALUES(?,?,?)")
                            ->execute([$newQid,$o['label'],$o['value_numeric']]);
                    }
                }
            }
            $pdo->commit();
            return $newTid;
        } catch(\Throwable $e){
            $pdo->rollBack();
            throw $e;
        }
    }

    private function validateSections100(int $testId): array {
        $pdo = DB::pdo();
        $st = $pdo->prepare("SELECT SUM(weight_pct) s FROM sections WHERE test_id=?");
        $st->execute([$testId]);
        $sum = floatval($st->fetch()['s'] ?? 0);
        return ['ok' => (abs($sum - 100.0) < 0.0001), 'sum' => $sum];
    }

    public function sample_json(){
        H::requireLogin(); H::requireAdmin();
        $sample = [
            'schema' => 'v1',
            'test' => [
                'title' => 'Sample Agile Readiness',
                'description' => 'Demo import file'
            ],
            'sections' => [
                [
                    'title' => 'Culture',
                    'weight_pct' => 50,
                    'display_order' => 1,
                    'questions' => [
                        [
                            'type_id' => 1,
                            'prompt' => 'We run regular retrospectives',
                            'weight_pct' => 50,
                            'metadata_json' => json_encode([
                                'likert_max' => 5,
                                'anchors' => ['Strongly disagree','Disagree','Neutral','Agree','Strongly agree']
                            ]),
                            'options' => []
                        ],
                        [
                            'type_id' => 2,
                            'prompt' => 'Primary delivery model',
                            'weight_pct' => 50,
                            'metadata_json' => '{}',
                            'options' => [
                                ['label'=>'Scrum','value_numeric'=>5],
                                ['label'=>'Kanban','value_numeric'=>4],
                                ['label'=>'Waterfall','value_numeric'=>1]
                            ]
                        ]
                    ]
                ],
                [
                    'title' => 'Engineering',
                    'weight_pct' => 50,
                    'display_order' => 2,
                    'questions' => [
                        [
                            'type_id' => 4,
                            'prompt' => 'Describe your CI process',
                            'weight_pct' => 100,
                            'metadata_json' => '{}',
                            'options' => []
                        ]
                    ]
                ]
            ]
        ];
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="test-sample.json"');
        echo json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
