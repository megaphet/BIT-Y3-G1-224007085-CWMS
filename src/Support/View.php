<?php
declare(strict_types=1);

namespace App\Support;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        $path = APP_ROOT . '/src/Views/' . $template . '.php';
        if (!is_file($path)) {
            http_response_code(500);
            throw new \RuntimeException('The requested view could not be found.');
        }

        extract($data, EXTR_SKIP);
        require $path;
    }
}
