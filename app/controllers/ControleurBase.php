<?php

namespace app\controllers;

/** Base de présentation : délègue aux écrans maquette pour conserver leur layout CSS. */
abstract class ControleurBase extends ScreenController
{
    protected function afficherTableauDeBord(string $role): void
    {
        $id = (int) ($_SESSION['utilisateur']['id'] ?? 0);
        if ($id <= 0) {
            $this->error(403);
            return;
        }
        $donnees = (new \app\services\TableauDeBord())->charger(
            $this->app->db(),
            $this->app->request()->query,
            $role,
            $id,
        );
        $vues = [
            'client' => 'client/tableau_de_bord',
            'management' => 'gestion/tableau_de_bord',
            'courier' => 'livreur/tableau_de_bord',
        ];
        $this->render($vues[$role], 'Tableau de bord', $role, $donnees);
    }
}
