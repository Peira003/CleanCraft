<?php

namespace App;

class Flash
{
    public static function set(string $message): void
    {
        $_SESSION['form_error'] = $message;
    }

    public static function pull(): ?string
    {
        $message = $_SESSION['form_error'] ?? null;
        unset($_SESSION['form_error']);

        return $message;
    }
}