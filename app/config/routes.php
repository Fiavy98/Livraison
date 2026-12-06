<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\ScreenController;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */
$screens = new ScreenController($app);
$app->set('flight.handle_errors', true);
$app->map('notFound', function () use ($screens) {
    $screens->error(404);
});
$app->map('error', function (Throwable $error) use ($app, $screens) {
    error_log((string) $error);
    $app->response()->clear();
    $screens->error(500);
});
$router->group(
    '',
    function (Router $router) use ($screens) {
        $router->get('/', [$screens, 'home']);
        $router->get('/inscription', function () use ($screens) {
            $screens->auth('register');
        });
        $router->get('/connexion', function () use ($screens) {
            $screens->auth('login');
        });
        require __DIR__ . '/../routes/client.php';
        require __DIR__ . '/../routes/operations.php';
        foreach ([403, 404, 500] as $code) {
            $router->get('/erreurs/' . $code, function () use ($screens, $code) {
                $screens->error($code);
            });
        }
        $router->get('/apercu/composants', [$screens, 'components']);
    },
    [SecurityHeadersMiddleware::class],
);
