<?php

use app\controllers\ControleurGestionClients;
use app\middlewares\CsrfMiddleware;
use app\middlewares\GestionMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group(
    '/gestion/clients',
    function (Router $router) {
        $router->get('', [ControleurGestionClients::class, 'liste']);
        $router->get('/nouveau', [ControleurGestionClients::class, 'nouveau']);
        $router->post('/nouveau', [ControleurGestionClients::class, 'creer']);
        $router->get('/@id:[0-9]+', [ControleurGestionClients::class, 'detailClient']);
        $router->get('/@id:[0-9]+/modifier', [ControleurGestionClients::class, 'modifier']);
        $router->post('/@id:[0-9]+/modifier', [ControleurGestionClients::class, 'enregistrer']);
        $router->get('/@id:[0-9]+/supprimer', [ControleurGestionClients::class, 'confirmation']);
        $router->post('/@id:[0-9]+/supprimer', [ControleurGestionClients::class, 'supprimer']);
    },
    [SecurityHeadersMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
);
