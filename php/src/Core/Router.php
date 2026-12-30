<?php

declare(strict_types=1);

namespace App\Core;

use App\Controller\AuthController;
use App\Controller\EinkaufsartikelController;
use App\Controller\EinkaufslisteController;
use App\Controller\EndprodukteController;
use App\Controller\ImportExportController;
use App\Controller\RezepteController;
use App\Controller\UebersichtController;

final class Router
{
    /** @var array<string, class-string> */
    private const ROUTEN = [
        '/'                => UebersichtController::class,
        '/login'           => AuthController::class,
        '/register'        => AuthController::class,
        '/logout'          => AuthController::class,
        '/admin'           => AuthController::class,
        '/admin/approve'   => AuthController::class,
        '/admin/reject'    => AuthController::class,
        '/einkaufsartikel' => EinkaufsartikelController::class,
        '/rezepte'         => RezepteController::class,
        '/endprodukte'     => EndprodukteController::class,
        '/einkaufsliste'   => EinkaufslisteController::class,
        '/import-export'   => ImportExportController::class,
    ];

    public function dispatch(Request $request): void
    {
        $klasse = self::ROUTEN[$request->path()] ?? null;
        if ($klasse === null) {
            (new Response('Nicht gefunden', 404))->send();
            return;
        }

        /** @var \App\Controller\Controller $controller */
        $controller = new $klasse();
        $controller->handle($request)->send();
    }
}