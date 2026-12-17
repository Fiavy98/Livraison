<?php

namespace app\controllers;

use app\middlewares\ApiVersionMiddleware;
use flight\Engine;

class ControleurApiLivraisonNegocie
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function lister(): void
	{
		$this->controleur()->lister();
	}

	public function lire(int $id): void
	{
		$this->controleur()->lire($id);
	}

	public function creer(): void
	{
		$this->controleur()->creer();
	}

	public function modifier(int $id): void
	{
		$this->controleur()->modifier($id);
	}

	public function supprimer(int $id): void
	{
		$this->controleur()->supprimer($id);
	}

	private function controleur()
	{
		if (ApiVersionMiddleware::versionPourRequete($this->app) === 2) {
			return new ControleurApiLivraisonV2($this->app);
		}
		return new ControleurApiLivraisonV1($this->app);
	}
}
