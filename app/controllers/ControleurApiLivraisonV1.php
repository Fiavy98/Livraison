<?php

namespace app\controllers;

use app\models\DemandeLivraison;
use flight\Engine;

class ControleurApiLivraisonV1
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function lister(): void
	{
		$modele = new DemandeLivraison($this->app->db());
		$this->app->json($modele->obtenirTous());
	}
}
