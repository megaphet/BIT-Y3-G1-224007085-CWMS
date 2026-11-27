<?php
declare(strict_types=1);

namespace App\Support;

abstract class Controller
{
    protected function render(string $template, array $data): void
    {
        View::render($template, $data);
    }
}
