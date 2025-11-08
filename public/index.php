<?php
declare(strict_types=1);
require __DIR__.'/../src/Core/Helpers.php';
require __DIR__.'/../src/Core/Database.php';

use Core\Helpers as H;

H::loadEnv(__DIR__."/../.env");
H::ensureSession();

spl_autoload_register(function($class){
    $base = __DIR__.'/../src/';
    $file = $base.str_replace('\\','/',$class).'.php';
    if(file_exists($file)) require $file;
});

$route = $_GET['route'] ?? 'home';

switch($route){
    case 'home':
        (new Controller\HomeController())->index(); break;
    case 'login':
        (new Controller\AuthController())->login(); break;
    case 'register':
        (new Controller\AuthController())->register(); break;
    case 'logout':
        (new Controller\AuthController())->logout(); break;

    // Dashboard
    case 'dashboard':
        (new Controller\DashboardController())->index(); break;

    // Tests
    case 'tests':
        (new Controller\TestController())->list(); break;
    case 'test_start':
        (new Controller\TestController())->start(); break;
    case 'test_resume':
        (new Controller\TestController())->resume(); break;
    case 'test_run':
        (new Controller\TestController())->run(); break;
  

    case 'test_finish':
        (new Controller\TestController())->finish(); break;
    case 'test_results':
        (new Controller\TestController())->results(); break;
    case 'attempt_delete':
        (new Controller\TestController())->deleteAttempt(); break;

    // Learn
    case 'courses':
        (new Controller\CourseController())->list(); break;
    case 'course':
        (new Controller\CourseController())->course(); break;
    case 'chapter':
        (new Controller\CourseController())->chapter(); break;
    case 'learn_mark':
        (new Controller\CourseController())->mark(); break;

    // AI Chat
    case 'chat':
        (new Controller\ChatController())->index(); break;
    case 'chat_send':
        (new Controller\ChatController())->send(); break;


    // Admin — Tests
    case 'admin_tests':
        (new Controller\AdminTestController())->index(); break;
    case 'admin_test_edit':
        (new Controller\AdminTestController())->edit(); break;
    case 'admin_test_delete':
        (new Controller\AdminTestController())->delete(); break;
    case 'admin_sections':
        (new Controller\AdminTestController())->sections(); break;
    case 'admin_section_edit':
        (new Controller\AdminTestController())->section_edit(); break;
    case 'admin_section_delete':
        (new Controller\AdminTestController())->section_delete(); break;
    case 'admin_questions':
        (new Controller\AdminTestController())->questions(); break;
    case 'admin_question_edit':
        (new Controller\AdminTestController())->question_edit(); break;
    case 'admin_options':
        (new Controller\AdminTestController())->options(); break;
    case 'admin_option_edit':
        (new Controller\AdminTestController())->option_edit(); break;

    // Admin — Courses
    case 'admin_courses':
        (new Controller\AdminCourseController())->index(); break;
    case 'admin_course_edit':
        (new Controller\AdminCourseController())->edit(); break;
    case 'admin_chapters':
        (new Controller\AdminCourseController())->chapters(); break;
    case 'admin_chapter_edit':
        (new Controller\AdminCourseController())->chapter_edit(); break;
    case 'admin_videos':
        (new Controller\AdminCourseController())->videos(); break;
    case 'admin_video_edit':
        (new Controller\AdminCourseController())->video_edit(); break;
    case 'admin_channels':
        (new Controller\AdminCourseController())->channels(); break;
    case 'admin_channel_edit':
        (new Controller\AdminCourseController())->channel_edit(); break;
    case 'admin_playlists':
        (new Controller\AdminCourseController())->playlists(); break;
    case 'admin_playlist_edit':
        (new Controller\AdminCourseController())->playlist_edit(); break;

    // Admin
    case 'admin_analytics':
        (new Controller\AdminAnalyticsController())->index(); break;
    case 'export_attempts_csv':
        (new Controller\AdminAnalyticsController())->exportAttempts(); break;
    case 'export_answers_csv':
        (new Controller\AdminAnalyticsController())->exportAnswers(); break;


    case 'admin_test_duplicate':
        (new Controller\AdminTestController())->duplicate(); break;
    case 'admin_test_preview':
        (new Controller\AdminTestController())->preview(); break;
    case 'admin_test_export':
        (new Controller\AdminTestController())->export(); break;
    case 'admin_test_import':
        (new Controller\AdminTestController())->import(); break;
    case 'admin_sections_reorder':
        (new Controller\AdminTestController())->sections_reorder(); break;
    case 'admin_questions_reorder':
        (new Controller\AdminTestController())->questions_reorder(); break;
    case 'admin_section_save_ajax':
        (new Controller\AdminTestController())->section_save_ajax(); break;
    case 'admin_test_archive':
        (new Controller\AdminTestController())->archive(); break;
    case 'admin_test_restore':
        (new Controller\AdminTestController())->restore(); break;
    case 'admin_course_duplicate':
        (new Controller\AdminCourseController())->duplicate(); break;
    case 'admin_ingest_playlist':
        (new Controller\AdminCourseController())->ingest_playlist(); break;
    case 'admin_refresh_metadata':
        (new Controller\AdminCourseController())->refresh_metadata(); break;
    case 'admin_course_delete':
        (new Controller\AdminCourseController())->delete(); break;
        (new Controller\AdminCourseController())->refresh_metadata(); break;
    case 'admin_api_attempts_over_time':
        (new Controller\AdminAnalyticsController())->api_attempts_over_time(); break;
    
    case 'admin_course_archive':
        (new Controller\AdminCourseController())->archive(); break;

    case 'admin_course_restore':
        (new Controller\AdminCourseController())->restore(); break;

    // public/index.php  (add inside the switch)
    case 'admin_test_import':       (new Controller\AdminTestController())->import(); break;
    case 'admin_test_sample_json':  (new Controller\AdminTestController())->sample_json(); break;

    // ...
    case 'test_save':
        (new \Controller\TestController())->save(); break;


// ...




    default:
        http_response_code(404); echo "Not found"; break;
}
