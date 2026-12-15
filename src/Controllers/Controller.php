<?php

namespace App\Controllers;

use http\Client\Curl\User;

abstract class Controller
{

    protected function redirect(string $path): never
    {
        header('Location: ' . BASE_URL . $path);
        exit();
    }

    protected function redirectWihtError(string $path, string $message): never
    {
        $_SESSION['form_error'] = $message;
        $this->redirect($path);
    }

    protected function requireLogin(): int
    {
        if (empty($_SESSION['userId'])) {
            $this->redirect('/login');
        }
        return (int) $_SESSION['userId'];
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }

    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../../views/' . $view . '.php';
    }
}