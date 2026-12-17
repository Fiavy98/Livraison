<?php

use app\controllers\ControleurErreur;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\ApiVersionMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
$apiVersion = static function () use ($app): ?int {
	return ApiVersionMiddleware::versionPourRequete($app);
};
$app->set('flight.handle_errors', true);
$app->map('notFound', function () use ($app, $apiVersion): void {
	$chemin = parse_url($app->request()->url, PHP_URL_PATH) ?: '';
	if (($version = $apiVersion()) !== null) {
		$app->response()->header('X-API-Version', (string) $version);
		if ($version === 1) {
			$app->response()->header('Deprecation', 'true');
			$app->response()->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
			$app->response()->header('Link', '</api/v2/livraisons>; rel="successor-version"');
		}
	}
	if ($version === 1) {
		$app->json(['erreur' => 'Route API introuvable'], 404);
		return;
	}
	if ($version === 2) {
		$app->json([
			'erreur' => [
				'code' => 'ROUTE_INTROUVABLE',
				'message' => 'Route API introuvable.',
				'champs' => (object) [],
			],
		], 404);
		return;
	}
	if (strpos($chemin, '/api/') === 0) {
		$app->json(['erreur' => 'Version ou route API introuvable'], 404);
		return;
	}
	(new ControleurErreur($app))->pageIntrouvable();
});
$app->map('error', function (Throwable $exception) use ($app, $apiVersion): void {
    error_log((string) $exception);
    $app->response()->clear();
	$chemin = parse_url($app->request()->url, PHP_URL_PATH) ?: '';
	if (($version = $apiVersion()) !== null) {
		$app->response()->header('X-API-Version', (string) $version);
		if ($version === 1) {
			$app->response()->header('Deprecation', 'true');
			$app->response()->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
			$app->response()->header('Link', '</api/v2/livraisons>; rel="successor-version"');
		}
	}
	if ($version === 1) {
		$app->json(['erreur' => 'Erreur interne'], 500);
		return;
	}
	if ($version === 2) {
		$app->json([
			'erreur' => [
				'code' => 'ERREUR_INTERNE',
				'message' => 'Une erreur interne est survenue.',
				'champs' => (object) [],
			],
		], 500);
		return;
	}
	if (strpos($chemin, '/api/') === 0) {
		$app->json(['erreur' => 'Erreur interne'], 500);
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
require __DIR__ . '/../routes/api.php';
