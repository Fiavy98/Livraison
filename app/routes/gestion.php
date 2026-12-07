<?php

use app\controllers\ControleurGestion;
use app\controllers\ControleurLivreur;
use app\middlewares\GestionMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\LivreurMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */
$router->group(
    '/gestion',
    function (Router $router) {
        $router->get(
            '',
            [ControleurGestion::class, 'tableauDeBord'],
            false,
            'gestion_tableau_de_bord',
        );
        $router->get(
            '/tableau-de-bord',
            [ControleurGestion::class, 'tableauDeBord'],
            false,
            'gestion_tableau_de_bord_detaille',
        );
        $router->get(
            '/demandes',
            [ControleurGestion::class, 'listeDemandes'],
            false,
            'gestion_demandes',
        );
        $router->get(
            '/demandes/en-attente',
            [ControleurGestion::class, 'demandesEnAttente'],
            false,
            'gestion_demandes_en_attente',
        );
        $router->get(
            '/demandes/@id:[0-9]+',
            [ControleurGestion::class, 'detailDemande'],
            false,
            'gestion_detail_demande',
        );
        $router->post(
            '/demandes/@id:[0-9]+/accepter',
            [ControleurGestion::class, 'accepterDemande'],
            false,
            'gestion_accepter_demande',
        );
        $router->post(
            '/demandes/@id:[0-9]+/refuser',
            [ControleurGestion::class, 'refuserDemande'],
            false,
            'gestion_refuser_demande',
        );
        $router->get(
            '/demandes/@id:[0-9]+/affecter',
            [ControleurGestion::class, 'affecterLivreur'],
            false,
            'gestion_affecter_livreur',
        );
        $router->post('/demandes/@id:[0-9]+/affecter', [
            ControleurGestion::class,
            'enregistrerAffectation',
        ]);
        $router->get(
            '/livreurs',
            [ControleurGestion::class, 'listeLivreurs'],
            false,
            'gestion_livreurs',
        );
        $router->post('/livreurs/@id:[0-9]+/etat', [
            ControleurGestion::class,
            'modifierEtatLivreur',
        ]);
        $router->get(
            '/livraisons',
            [ControleurGestion::class, 'listeLivraisons'],
            false,
            'gestion_livraisons',
        );
        $router->get(
            '/livraisons/en-cours',
            [ControleurGestion::class, 'listeLivraisons'],
            false,
            'gestion_livraisons_en_cours',
        );
        $router->get(
            '/livraisons/historique',
            [ControleurGestion::class, 'historiqueLivraisons'],
            false,
            'gestion_historique_livraisons',
        );
    },
    [SecurityHeadersMiddleware::class, GestionMiddleware::class, CsrfMiddleware::class],
);

$router->group(
    '/livreur',
    function (Router $router) {
        $router->get(
            '',
            [ControleurLivreur::class, 'tableauDeBord'],
            false,
            'livreur_tableau_de_bord',
        );
        $router->get(
            '/tableau-de-bord',
            [ControleurLivreur::class, 'tableauDeBord'],
            false,
            'livreur_tableau_de_bord_detaille',
        );
        $router->get(
            '/missions',
            [ControleurLivreur::class, 'listeMissions'],
            false,
            'livreur_missions',
        );
        $router->get(
            '/missions/historique',
            [ControleurLivreur::class, 'historiqueMissions'],
            false,
            'livreur_historique',
        );
        $router->get(
            '/missions/@id:[0-9]+',
            [ControleurLivreur::class, 'detailMission'],
            false,
            'livreur_detail_mission',
        );
        $router->get(
            '/missions/@id:[0-9]+/maj',
            [ControleurLivreur::class, 'mettreAJourMission'],
            false,
            'livreur_mise_a_jour',
        );
        $router->post('/missions/@id:[0-9]+/maj', [
            ControleurLivreur::class,
            'enregistrerAvancement',
        ]);
        $router->get(
            '/missions/@id:[0-9]+/recuperation',
            [ControleurLivreur::class, 'confirmerCollecte'],
            false,
            'livreur_confirmer_collecte',
        );
        $router->get(
            '/missions/@id:[0-9]+/transport',
            [ControleurLivreur::class, 'demarrerTransport'],
            false,
            'livreur_demarrer_transport',
        );
        $router->get(
            '/missions/@id:[0-9]+/livree',
            [ControleurLivreur::class, 'confirmerLivraison'],
            false,
            'livreur_confirmer_livraison',
        );
        $router->get(
            '/missions/@id:[0-9]+/echec',
            [ControleurLivreur::class, 'signalerEchec'],
            false,
            'livreur_signaler_echec',
        );
    },
    [SecurityHeadersMiddleware::class, LivreurMiddleware::class, CsrfMiddleware::class],
);
