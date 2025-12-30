<?php

namespace App\Core;

use App\Config;

class Router
{
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $path, string $handler, bool $protected = false): void
    {
        $this->routes['GET'][$this->normalize($path)] = [$handler, $protected];
    }

    public function post(string $path, string $handler, bool $protected = false): void
    {
        $this->routes['POST'][$this->normalize($path)] = [$handler, $protected];
    }

    public function dispatch(string $uri, string $method): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';
        $normalized = $this->normalize($path);

        $routes = $this->routes[$method] ?? [];
        if (!isset($routes[$normalized])) {
            http_response_code(404);
            echo '404 Not Found';
            return;
        }

        [$handler, $protected] = $routes[$normalized];

        if ($protected && empty($_SESSION[Config::SESSION_USER_KEY])) {
            $this->redirect('/login');
            return;
        }

        [$controllerName, $methodName] = explode('@', $handler);
        $fqcn = 'App\\Controllers\\' . $controllerName;

        if (!class_exists($fqcn)) {
            http_response_code(500);
            echo 'Controller not found';
            return;
        }

        $controller = new $fqcn();
        if (!method_exists($controller, $methodName)) {
            http_response_code(500);
            echo 'Action not found';
            return;
        }

        $controller->$methodName();
    }

    private function normalize(string $path): string
    {
        $base = Config::BASE_URL;
        
        // Remove base URL from path
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        
        // Remove index.php if present
        if (str_ends_with($path, '/index.php')) {
            $path = substr($path, 0, -10); // Remove '/index.php'
        } elseif (str_ends_with($path, 'index.php')) {
            $path = substr($path, 0, -9); // Remove 'index.php'
        }
        
        // Normalize empty path to root
        if ($path === '' || $path === '/') {
            return '/';
        }
        
        return rtrim($path, '/');
    }

    private function redirect(string $path): void
    {
        $location = rtrim(Config::BASE_URL, '/') . $path;
        header('Location: ' . $location);
        exit;
    }
}


