<?php

use app\controllers\ControleurApiLivraisonV1;
use app\middlewares\GestionMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
	'/api/v1',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV1::class, 'lister']);
	},
	[SecurityHeadersMiddleware::class, GestionMiddleware::class],
);
