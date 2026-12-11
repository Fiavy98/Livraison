<?php

use app\controllers\ControleurAdministration;
use app\middlewares\AdminMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group(
    '/admin',
    function (Router $router) {
        $router->get('', [ControleurAdministration::class, 'personnel']);
        $router->get('/personnel', [ControleurAdministration::class, 'personnel']);
        $router->get('/journal', [ControleurAdministration::class, 'journal']);
        $router->post('/personnel', [ControleurAdministration::class, 'creerCompte']);
        $router->post('/personnel/@id:[0-9]+/etat', [
            ControleurAdministration::class,
            'modifierEtat',
        ]);
    },
    [SecurityHeadersMiddleware::class, AdminMiddleware::class, CsrfMiddleware::class],
);
