<?php

namespace App\Controllers;


use App\Models\LoginAttempt;
use App\Models\User;

class AuthController extends Controller
{
    public function showLoginForm(): void
    {
        $this->render('login', [], ['title' => 'CleanCraft - Logowanie', 'styles' => ['forms'], 'backUrl' => '/']);
    }

    public function showRegisterForm(): void
    {
        $this->render('register', [], ['title' => 'CleanCraft - Rejestracja', 'styles' => ['forms'], 'backUrl' => '/login']);
    }

    public function login(): void
    {

        $ip = $this->clientIp();
        $emailKey = mb_substr(mb_strtolower(trim($_POST['email'] ?? '')), 0, 255);

        if (LoginAttempt::isBlocked('login', $ip, $emailKey)) {
            $this->redirectWithError('/login', 'Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za 15 minut.');
        }

        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $email = $email ? mb_strtolower($email) : false;
        $password = $_POST['password'] ?? '';
        if (strlen($password) > 72) {
            $password = '';
        }
        $user = $email ? User::findByEmail($email) : null;

        if (!$email || $password === '' || !$user || !password_verify($password, $user['password'])) {
            LoginAttempt::record('login', $ip, $emailKey);
            $this->redirectWithError('/login', 'Nieprawidłowy e-mail lub hasło.');
        }

        LoginAttempt::clear('login', $ip, $emailKey);
        $this->startSession($user);
        $this->redirectAfterLogin();
    }

    public function register(): void
    {
        $ip = $this->clientIp();

        if (LoginAttempt::isBlocked('register', $ip)) {
            $this->redirectWithError('/register', 'Zbyt wiele prób rejestracji. Spróbuj ponownie za godzinę.');
        }

        LoginAttempt::record('register', $ip);

        $name = trim($_POST['name'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $email = $email ? mb_strtolower($email) : false;
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        $error = match (true) {
            $name === '' || mb_strlen($name) > 30 => 'Podaj imię (maks. 30 znaków).',
            !$email || strlen($email) > 255       => 'Podaj poprawny adres e-mail.',
            strlen($password) < 8                 => 'Hasło musi mieć co najmniej 8 znaków.',
            strlen($password) > 72                => 'Hasło może mieć maksymalnie 72 znaków.',
            $password != $confirm                 => 'Hasła nie są takie same.',
            User::findByEmail($email) !== null    => 'Konto z tym adresem e-mail już istnieje.',
            default                               => null,
        };

        if ($error) {
            $this->redirectWithError('/register', $error);
        }

        try {
            $id = User::create($name, $email, $password);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->redirectWithError('/register', 'Konto z tym adresem e-mail już istnieje.');
            }
            throw $e;
        }

        $this->startSession(User::findById($id));
        $this->redirectAfterLogin();
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        $this->redirect('/');
    }

    private function startSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['userId'] = (int) $user['id'];
        $_SESSION['userRole'] = $user['role'];
    }

    private function redirectAfterLogin(): void
    {
        if (!empty($_SESSION['pending_join_code'])) {
            $code = $_SESSION['pending_join_code'];
            unset($_SESSION['pending_join_code']);
            $this->redirect('/dolacz/' . rawurlencode($code));
        }

        $this->redirect('/plans');
    }
}