<?php

use app\controllers\ControleurCorbeille;
use app\middlewares\AdminMiddleware;
use app\middlewares\CompteMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('/corbeille', function (Router $router) {
    $router->get('', [ControleurCorbeille::class, 'liste']);
    $router->post('/@id:[0-9]+/restaurer', [ControleurCorbeille::class, 'restaurer']);
    $router->post('/@id:[0-9]+/purger', [ControleurCorbeille::class, 'purger']);
}, [SecurityHeadersMiddleware::class, CompteMiddleware::class, CsrfMiddleware::class]);

$router->group('/admin/journal', function (Router $router) {
    $router->get('', [ControleurCorbeille::class, 'journal']);
}, [SecurityHeadersMiddleware::class, AdminMiddleware::class, CsrfMiddleware::class]);
