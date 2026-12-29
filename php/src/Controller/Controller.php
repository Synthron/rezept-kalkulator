<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

abstract class Controller
{
    abstract public function handle(Request $request): Response;

    /** @param array<string, mixed> $daten */
    protected function render(string $template, array $daten = []): Response
    {
        return Response::html(View::render($template, $daten));
    }

    protected function redirect(string $url): Response
    {
        return Response::redirect($url);
    }

    protected function userId(): int
    {
        return Auth::id() ?? 0;
    }
}