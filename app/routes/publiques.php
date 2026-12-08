<?php

use app\controllers\ControleurAuthentification;
use app\controllers\ControleurErreur;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
<<<<<<< HEAD
$router->group('', function (Router $router) {
    $router->get('/', [ControleurAuthentification::class, 'accueil'], false, 'accueil');
    $router->get('/inscription', [ControleurAuthentification::class, 'inscription'], false, 'inscription');
    $router->get('/connexion', [ControleurAuthentification::class, 'connexion'], false, 'connexion');
    $router->post('/connexion', [ControleurAuthentification::class, 'traiterConnexion'], false, 'traiter_connexion');
    $router->post('/deconnexion', [ControleurAuthentification::class, 'deconnexion'], false, 'deconnexion');
    $router->get('/apercu/composants', [ControleurAuthentification::class, 'composants'], false, 'apercu_composants');
    $router->get('/erreurs/403', [ControleurErreur::class, 'accesInterdit'], false, 'erreur_403');
    $router->get('/erreurs/404', [ControleurErreur::class, 'pageIntrouvable'], false, 'erreur_404');
    $router->get('/erreurs/500', [ControleurErreur::class, 'erreurServeur'], false, 'erreur_500');
    $router->post('/inscription', [ControleurAuthentification::class, 'traiterInscription'], false, 'traiter_inscription');
}, [SecurityHeadersMiddleware::class]);

=======
$router->group(
    '',
    function (Router $router) {
        $router->get('/', [ControleurAuthentification::class, 'accueil'], false, 'accueil');
        $router->get(
            '/inscription',
            [ControleurAuthentification::class, 'inscription'],
            false,
            'inscription',
        );
        $router->get(
            '/connexion',
            [ControleurAuthentification::class, 'connexion'],
            false,
            'connexion',
        );
        $router->post(
            '/connexion',
            [ControleurAuthentification::class, 'traiterConnexion'],
            false,
            'traiter_connexion',
        );
        $router->post('/deconnexion', [ControleurAuthentification::class, 'deconnexion']);
        $router->get(
            '/apercu/composants',
            [ControleurAuthentification::class, 'composants'],
            false,
            'apercu_composants',
        );
        $router->get(
            '/erreurs/403',
            [ControleurErreur::class, 'accesInterdit'],
            false,
            'erreur_403',
        );
        $router->get(
            '/erreurs/404',
            [ControleurErreur::class, 'pageIntrouvable'],
            false,
            'erreur_404',
        );
        $router->get(
            '/erreurs/500',
            [ControleurErreur::class, 'erreurServeur'],
            false,
            'erreur_500',
        );
        $router->post(
            '/inscription',
            [ControleurAuthentification::class, 'traiterInscription'],
            false,
            'traiter_inscription',
        );
    },
    [SecurityHeadersMiddleware::class, CsrfMiddleware::class],
);
>>>>>>> 03f0f34d3d2d5544173701432dcb81bc09e6cfd5
