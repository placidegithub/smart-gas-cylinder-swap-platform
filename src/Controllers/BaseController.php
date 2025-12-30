<?php

namespace App\Controllers;

use App\Config;

class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $baseUrl = rtrim(Config::BASE_URL, '/');

        $viewFile = __DIR__ . '/../../views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(500);
            echo 'View not found: ' . htmlspecialchars($view);
            return;
        }

        require __DIR__ . '/../../views/layout/header.php';
        require $viewFile;
        require __DIR__ . '/../../views/layout/footer.php';
    }

    protected function redirect(string $path): void
    {
        $location = rtrim(Config::BASE_URL, '/') . $path;
        header('Location: ' . $location);
        exit;
    }
}


