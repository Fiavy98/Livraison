<?php

use app\controllers\ControleurApiLivraisonV1;
use app\controllers\ControleurApiLivraisonV2;
use app\controllers\ControleurApiLivraisonNegocie;
use app\middlewares\GestionMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\DeprecationMiddleware;
use app\middlewares\ApiVersionMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->get('/api', static function () use ($app): void {
	$app->json([
		'versions' => [
			['version' => 'v1', 'etat' => 'dépréciée', 'url' => '/api/v1', 'sunset' => '2027-06-30T23:59:59Z'],
			['version' => 'v2', 'etat' => 'stable', 'url' => '/api/v2'],
		],
	]);
});

$router->get('/api/openapi.yaml', static function () use ($app): void {
	$specification = file_get_contents(__DIR__ . '/../../docs/openapi.yaml');
	if ($specification === false) {
		$app->json(['erreur' => 'Spécification OpenAPI indisponible'], 500);
		return;
	}
	$app->response()->header('Content-Type', 'application/yaml; charset=utf-8');
	$app->response()->write($specification);
});

$router->get('/api/docs', static function () use ($app): void {
	$html = <<<'HTML'
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Documentation API Livraison</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script>window.onload = () => SwaggerUIBundle({url: '/api/openapi.yaml', dom_id: '#swagger-ui'});</script>
</body>
</html>
HTML;
	$app->response()->header('Content-Type', 'text/html; charset=utf-8');
	$app->response()->write($html);
});

$negocie = new ControleurApiLivraisonNegocie($app);
$router->group(
	'/api',
	function (Router $router) use ($negocie): void {
		$router->get('/livraisons', [$negocie, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [$negocie, 'lire']);
		$router->post('/livraisons', [$negocie, 'creer']);
		$router->put('/livraisons/@id:[0-9]+', [$negocie, 'modifier']);
		$router->delete('/livraisons/@id:[0-9]+', [$negocie, 'supprimer']);
	},
	[SecurityHeadersMiddleware::class, ApiVersionMiddleware::class, DeprecationMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
);

$router->group(
	'/api/v1',
	function (Router $router): void {
		$router->get('/livraisons', [ControleurApiLivraisonV1::class, 'lister']);
		$router->get('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'lire']);
		$router->post('/livraisons', [ControleurApiLivraisonV1::class, 'creer']);
		$router->put('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'modifier']);
		$router->delete('/livraisons/@id:[0-9]+', [ControleurApiLivraisonV1::class, 'supprimer']);
	},
	[SecurityHeadersMiddleware::class, ApiVersionMiddleware::class, DeprecationMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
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
	[SecurityHeadersMiddleware::class, ApiVersionMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
);
