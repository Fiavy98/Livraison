<?php

use app\api\v1\LivraisonControllerV1;
use app\middlewares\ClientMiddleware;
use flight\net\Router;

require_once __DIR__ . '/v1/LivraisonPresenterV1.php';
require_once __DIR__ . '/v1/LivraisonControllerV1.php';

$controleurV1 = new LivraisonControllerV1($app);
$router->group('/api/v1', function (Router $router) use ($controleurV1): void {
    $router->get('/livraisons', [$controleurV1, 'lister']);
    $router->get('/livraisons/@id:[0-9]+', [$controleurV1, 'lire']);
}, [ClientMiddleware::class]);
