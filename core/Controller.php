<?php
declare(strict_types=1);

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'app'): void
    {
        if (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $view) || str_contains($view, '..')) {
            throw new InvalidArgumentException('Invalid view identifier.');
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $viewFile = $root . '/views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === '' || $layout === 'none') {
            echo $content;
            return;
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $layout)) {
            throw new InvalidArgumentException('Invalid layout identifier.');
        }

        $layoutFile = $root . '/views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout not found: {$layout}");
        }

        require $layoutFile;
    }

    protected function json(array $payload, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $url): void
    {
        $safeUrl = str_replace(["\r", "\n"], '', $url);
        header('Location: ' . $safeUrl);
        exit;
    }

    protected function flash(string $type, string $message, string $title = ''): void
    {
        FlashHelper::add($type, $message, $title);
    }
}
