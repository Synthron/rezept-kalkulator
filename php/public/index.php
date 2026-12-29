<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Core\Decimal;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

Decimal::assertAvailable();
Session::start();

(new Router())->dispatch(new Request());