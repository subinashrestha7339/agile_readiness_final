<?php
// src/Controller/HomeController.php
declare(strict_types=1);
namespace Controller;
use Core\Helpers as H;

class HomeController {
    public function index() {
        $title = "Welcome";
        ob_start(); include __DIR__."/../View/home/index.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }
}
