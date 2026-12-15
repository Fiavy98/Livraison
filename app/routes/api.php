<?php

use app\controllers\ControleurApiLivraisonV1;
use app\controllers\ControleurApiLivraisonV2;
use app\middlewares\GestionMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
	'/api/v1',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV1::class, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'lire']);
	},
	[SecurityHeadersMiddleware::class, GestionMiddleware::class],
);

$router->group(
	'/api/v2',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV2::class, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV2::class, 'lire']);
	},
	[SecurityHeadersMiddleware::class, GestionMiddleware::class],
);
