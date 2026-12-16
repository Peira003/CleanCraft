<?php

namespace App;

class View
{
    public static function render(string $view, array $data = [], array $page = []): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';
        $content = ob_get_clean();

        $title = $page['title'] ?? 'CleanCraft';
        $styles = $page['styles'] ?? [];
        $scripts = $page['scripts'] ?? [];
        $backUrl = $page['backUrl'] ?? null;

        require __DIR__ . '/../views/layout.php';
    }
}