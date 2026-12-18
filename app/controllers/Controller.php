<?php
declare(strict_types=1);

/**
 * Base Controller
 * Provides shared rendering, JSON, validation, and redirect helpers.
 */
abstract class Controller
{
    protected function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        view($template, $data, $layout);
    }

    protected function json(array $payload, int $status = 200): never
    {
        json_response($payload, $status);
    }

    protected function redirect(string $path, int $status = 302): never
    {
        redirect($path, $status);
    }

    protected function validate(array $data, array $rules, array $labels = []): Validator
    {
        return Validator::make($data, $rules, $labels);
    }
}
