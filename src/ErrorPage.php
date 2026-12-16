<?php

namespace App;

use App\View;

class ErrorPage
{
    public static function show(int $code, string $title, string $message): never
    {
        http_response_code($code);
        View::render(
            'error',
            ['code' => $code, 'title' => $title, 'message' => $message],
            ['title' => $title, 'styles' => ['forms']]
        );
        exit;
    }
}