<?php

use app\api\v1\LivraisonControllerV1;
use app\api\ClientApiMiddleware;
use app\api\Reponse;
use flight\net\Router;

require_once __DIR__ . '/ClientApiMiddleware.php';
require_once __DIR__ . '/v1/LivraisonPresenterV1.php';
require_once __DIR__ . '/v1/LivraisonControllerV1.php';

$controleurV1 = new LivraisonControllerV1($app);
$router->group('/api/v1', function (Router $router) use ($controleurV1, $app): void {
    $router->get('/livraisons', [$controleurV1, 'lister']);
    $router->get('/livraisons/@id:[0-9]+', [$controleurV1, 'lire']);
    $methodeInterdite = static function () use ($app): void {
        $app->response()->header('Allow', 'GET');
        Reponse::erreur($app, 'Méthode non autorisée', 405);
    };
    $router->map('/livraisons', $methodeInterdite);
    $router->map('/livraisons/@id:[0-9]+', $methodeInterdite);
}, [ClientApiMiddleware::class]);
