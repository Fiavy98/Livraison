<?php

use app\controllers\ControleurCorbeille;
use app\controllers\ControleurPreferences;
use app\middlewares\AdminMiddleware;
use app\middlewares\CompteMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('/compte', function (Router $router) {
    $router->get('/preferences', [ControleurPreferences::class, 'page']);
    $router->post('/preferences', [ControleurPreferences::class, 'enregistrer']);
}, [SecurityHeadersMiddleware::class, CompteMiddleware::class, CsrfMiddleware::class]);

$router->group('/corbeille', function (Router $router) {
    $router->get('', [ControleurCorbeille::class, 'liste']);
    $router->post('/@id:[0-9]+/restaurer', [ControleurCorbeille::class, 'restaurer']);
    $router->post('/@id:[0-9]+/purger', [ControleurCorbeille::class, 'purger']);
}, [SecurityHeadersMiddleware::class, CompteMiddleware::class, CsrfMiddleware::class]);

$router->group('/admin/journal-corbeille', function (Router $router) {
    $router->get('', [ControleurCorbeille::class, 'journal']);
}, [SecurityHeadersMiddleware::class, AdminMiddleware::class, CsrfMiddleware::class]);
