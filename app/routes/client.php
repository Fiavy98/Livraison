<?php

use app\controllers\ControleurClient;
use app\controllers\ControleurDemandeLivraison;
use app\middlewares\ClientMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
    '/client',
    function (Router $router) {
        $router->get(
            '',
            [ControleurClient::class, 'tableauDeBord'],
            false,
            'client_tableau_de_bord',
        );
        $router->get(
            '/tableau-de-bord',
            [ControleurClient::class, 'tableauDeBord'],
            false,
            'client_tableau_de_bord_detaille',
        );
        $router->get('/profil', [ControleurClient::class, 'profil'], false, 'client_profil');
        $router->get(
            '/profil/modifier',
            [ControleurClient::class, 'pageModifierProfil'],
            false,
            'client_modifier_profil',
        );
        $router->post('/profil/modifier', [ControleurClient::class, 'modifierProfil']);
        $router->get(
            '/mot-de-passe',
            [ControleurClient::class, 'pageModifierMotDePasse'],
            false,
            'client_modifier_mot_de_passe',
        );
        $router->post('/mot-de-passe', [ControleurClient::class, 'modifierMotDePasse']);

        $router->get(
            '/livraisons/nouvelle',
            [ControleurDemandeLivraison::class, 'nouvelleDemande'],
            false,
            'client_nouvelle_demande',
        );
        $router->post('/livraisons/nouvelle', [ControleurDemandeLivraison::class, 'creerDemande']);
        $router->get(
            '/livraisons',
            [ControleurDemandeLivraison::class, 'listeDemandesClient'],
            false,
            'client_liste_demandes',
        );
        $router->get(
            '/livraisons/@id:[0-9]+',
            [ControleurDemandeLivraison::class, 'detailDemandeClient'],
            false,
            'client_detail_demande',
        );
        $router->post('/livraisons/@id:[0-9]+/annuler', [
            ControleurDemandeLivraison::class,
            'annulerDemande',
        ]);
        $router->post('/livraisons/@id:[0-9]+/supprimer', [
            ControleurDemandeLivraison::class,
            'supprimerDemande',
        ]);

        // Alias français conservés pour les URL déjà présentes dans les écrans maquette.
        $router->get('/demandes/nouvelle', [ControleurDemandeLivraison::class, 'nouvelleDemande']);
        $router->get('/demandes', [ControleurDemandeLivraison::class, 'listeDemandesClient']);
        $router->get('/demandes/@id:[0-9]+', [
            ControleurDemandeLivraison::class,
            'detailDemandeClient',
        ]);
    },
    [SecurityHeadersMiddleware::class, ClientMiddleware::class, CsrfMiddleware::class],
);
