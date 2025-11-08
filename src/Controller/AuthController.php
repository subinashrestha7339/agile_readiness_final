<?php
// src/Controller/AuthController.php
declare(strict_types=1);

namespace Controller;
use Core\Helpers as H;
use Core\Database as DB;

class AuthController {
    public function login() {
        if (H::isPost()) {
            H::verifyCsrf();
            $email = trim($_POST['email'] ?? '');
            $pass  = strval($_POST['password'] ?? '');
            $pdo = DB::pdo();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($pass, $user['password_hash'])) {
                $_SESSION['user'] = $user;
                $go = strval($_POST['next'] ?? ''); if($go && str_starts_with($go,'?route=')) { header('Location: '.$go); exit; } H::redirect('?route=dashboard');
            } else {
                $error = "Invalid credentials";
            }
        }
        $title = "Login";
        ob_start(); include __DIR__."/../View/auth/login.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function register() {
        if (H::isPost()) {
            H::verifyCsrf();
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $pass = strval($_POST['password'] ?? '');
            if (!$name || !$email || !$pass) $error="All fields required";
            else {
                $pdo = DB::pdo();
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) $error="Email already registered";
                else {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $pdo->prepare("INSERT INTO users(role,email,password_hash,name) VALUES('customer',?,?,?)")
                        ->execute([$email,$hash,$name]);
                    $_SESSION['user'] = ['email'=>$email,'role'=>'customer','name'=>$name,'id'=>$pdo->lastInsertId()];
                    $go = strval($_POST['next'] ?? ''); if($go && str_starts_with($go,'?route=')) { header('Location: '.$go); exit; } H::redirect('?route=dashboard');
                }
            }
        }
        $title = "Register";
        ob_start(); include __DIR__."/../View/auth/register.php"; $content = ob_get_clean();
        include __DIR__."/../View/layout.php";
    }

    public function logout() {
        $_SESSION = []; session_destroy();
        H::redirect('?route=home');
    }
}
