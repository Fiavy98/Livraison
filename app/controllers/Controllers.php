<?php

namespace app\controllers;

use flight\Engine;
use app\models\Livraison;

use Flight;

class Controllers
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function getAllLivraison()
    {
        $livr = new Livraison(Flight::db());
        $lsLivr = $livr->AllLivraison();

        Flight::render('accueil', ['lsLivraison' => $lsLivr]);
    }
}
