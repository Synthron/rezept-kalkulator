<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Core\Decimal;
use App\Core\Fehlermeldung;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

// Fehlerdetails nur ins Server-Log, nie in die Ausgabe.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (\Throwable $fehler): void {
    error_log((string) $fehler);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo Fehlermeldung::ALLGEMEIN;
});

Decimal::assertAvailable();
Session::start();

(new Router())->dispatch(new Request());