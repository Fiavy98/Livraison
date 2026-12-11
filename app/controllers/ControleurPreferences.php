<?php

namespace app\controllers;

use app\services\Preferences;
use InvalidArgumentException;

class ControleurPreferences extends ControleurBase
{
    public function page(): void
    {
        $role = ['CLIENT' => 'client', 'LIVREUR' => 'courier', 'GESTIONNAIRE' => 'management',
            'ADMINISTRATEUR' => 'management'][$_SESSION['utilisateur']['role']];
        $this->render('compte/preferences', 'Préférences', $role, [
            'options' => Preferences::lire($this->app->db(), (int) $_SESSION['utilisateur']['id']),
            'erreurPreferences' => '',
            'preferencesSauvees' => $this->app->request()->query->succes === 'oui',
        ]);
    }

    public function enregistrer(): void
    {
        $data = $this->app->request()->data;
        try {
            Preferences::enregistrer($this->app->db(), (int) $_SESSION['utilisateur']['id'], $data->langue, $data->notifications);
        } catch (InvalidArgumentException $exception) {
            $this->app->response()->status(422);
            $role = ['CLIENT' => 'client', 'LIVREUR' => 'courier', 'GESTIONNAIRE' => 'management',
                'ADMINISTRATEUR' => 'management'][$_SESSION['utilisateur']['role']];
            $this->render('compte/preferences', 'Préférences', $role, [
                'options' => Preferences::lire($this->app->db(), (int) $_SESSION['utilisateur']['id']),
                'erreurPreferences' => $exception->getMessage(), 'preferencesSauvees' => false,
            ]);
            return;
        }
        $this->app->redirect('/compte/preferences?succes=oui');
    }
}
