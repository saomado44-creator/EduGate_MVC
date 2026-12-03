<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $viewPath = dirname(__DIR__) . '/Views/' . $view . '.php';

        if (!is_file($viewPath)) {
            throw new \RuntimeException('No se encontró la vista solicitada.');
        }

        require $viewPath;
    }

    protected function redirect(string $route): never
    {
        header('Location: ' . url($route));
        exit;
    }
}
