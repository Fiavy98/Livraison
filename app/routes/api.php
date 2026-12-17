<?php

use app\controllers\ControleurApiLivraisonV1;
use app\controllers\ControleurApiLivraisonV2;
use app\middlewares\GestionMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\DeprecationMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
	'/api/v1',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV1::class, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'lire']);
		$router->post('/livraisons', [ControleurApiLivraisonV1::class, 'creer']);
		$router->put('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'modifier']);
		$router->delete('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'supprimer']);
	},
	[SecurityHeadersMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class, DeprecationMiddleware::class],
);

$router->group(
	'/api/v2',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV2::class, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV2::class, 'lire']);
		$router->post('/livraisons', [ControleurApiLivraisonV2::class, 'creer']);
		$router->put('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV2::class, 'modifier']);
		$router->delete('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV2::class, 'supprimer']);
	},
	[SecurityHeadersMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
);
