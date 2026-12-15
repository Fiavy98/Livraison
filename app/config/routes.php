<?php

use app\api\Reponse;
use app\controllers\ControleurErreur;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
require_once __DIR__ . '/../../api/Reponse.php';
$estApi = static function () use ($app): bool {
    $chemin = parse_url($app->request()->url, PHP_URL_PATH) ?? '';
    return $chemin === '/api' || strpos($chemin, '/api/') === 0;
};

$app->set('flight.handle_errors', true);
$app->map('notFound', function () use ($app, $estApi): void {
    if ($estApi()) {
        Reponse::erreur($app, 'Route introuvable', 404);
        return;
    }
    (new ControleurErreur($app))->pageIntrouvable();
});
$app->map('error', function (Throwable $exception) use ($app, $estApi): void {
    error_log((string) $exception);
    $app->response()->clear();
    if ($estApi()) {
        Reponse::erreur($app, 'Erreur interne', 500);
        return;
    }
    (new ControleurErreur($app))->erreurServeur();
});

require __DIR__ . '/../routes/publiques.php';
require __DIR__ . '/../routes/client.php';
require __DIR__ . '/../routes/gestion.php';
require __DIR__ . '/../routes/administration.php';
require __DIR__ . '/../routes/clients.php';
require __DIR__ . '/../routes/confort.php';
require __DIR__ . '/../../api/routes.php';
