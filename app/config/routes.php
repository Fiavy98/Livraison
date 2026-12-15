<?php

use app\controllers\ControleurErreur;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
$app->set('flight.handle_errors', true);
$app->map('notFound', function () use ($app): void {
	(new ControleurErreur($app))->pageIntrouvable();
});
$app->map('error', function (Throwable $exception) use ($app): void {
    error_log((string) $exception);
    $app->response()->clear();
    (new ControleurErreur($app))->erreurServeur();
});

require __DIR__ . '/../routes/publiques.php';
require __DIR__ . '/../routes/client.php';
require __DIR__ . '/../routes/gestion.php';
require __DIR__ . '/../routes/administration.php';
require __DIR__ . '/../routes/clients.php';
require __DIR__ . '/../routes/confort.php';
require __DIR__ . '/../../api/routes.php';
