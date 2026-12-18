<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Front controller
|--------------------------------------------------------------------------
*/

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    App\Core\Response::redirect('/install.php');
}

$request = App\Core\Request::capture();

$router = require APP_PATH . '/routes.php';

$router->dispatch($request);
