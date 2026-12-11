<?php

use app\controllers\ControleurAuthentification;
use app\controllers\ControleurErreur;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
    '',
    function (Router $router) {
        $router->get('/', [ControleurAuthentification::class, 'accueil'], false, 'accueil');
        $router->get('/inscription', [ControleurAuthentification::class, 'inscription'], false, 'inscription');
        $router->get('/connexion', [ControleurAuthentification::class, 'connexion'], false, 'connexion');
        $router->get('/mot-de-passe-oublie', [ControleurAuthentification::class, 'motDePasseOublie'], false, 'mot_de_passe_oublie');
        $router->post('/mot-de-passe-oublie', [ControleurAuthentification::class, 'traiterMotDePasseOublie'], false, 'traiter_mot_de_passe_oublie');
        $router->get('/nouveau-mot-de-passe',[ControleurAuthentification::class, 'nouveauMotDePasse'],false,'nouveau_mot_de_passe');
        $router->post('/nouveau-mot-de-passe', [ControleurAuthentification::class, 'traiterNouveauMotDePasse'], false, 'traiter_nouveau_mot_de_passe');
        $router->post('/mot-de-passe-oublie/envoyer',[ControleurAuthentification::class, 'envoyerLienReinitialisation'],false,'envoyer_lien_reinitialisation');
        $router->post('/connexion', [ControleurAuthentification::class, 'traiterConnexion'], false, 'traiter_connexion');
        $router->post('/deconnexion', [ControleurAuthentification::class, 'deconnexion'], false, 'deconnexion');
        $router->get('/apercu/composants', [ControleurAuthentification::class, 'composants'], false, 'apercu_composants');
        $router->get('/erreurs/403', [ControleurErreur::class, 'accesInterdit'], false, 'erreur_403');
        $router->get('/erreurs/404', [ControleurErreur::class, 'pageIntrouvable'], false, 'erreur_404');
        $router->get('/erreurs/500', [ControleurErreur::class, 'erreurServeur'], false, 'erreur_500');
        $router->post('/inscription', [ControleurAuthentification::class, 'traiterInscription'], false, 'traiter_inscription');
    },
    [SecurityHeadersMiddleware::class, CsrfMiddleware::class],
);
