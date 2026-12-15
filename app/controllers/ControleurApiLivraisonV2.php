<?php

namespace app\controllers;

use app\models\DemandeLivraison;
use flight\Engine;

class ControleurApiLivraisonV2
{
	private Engine $app;

	private const ETATS = [
		'EN_ATTENTE',
		'ACCEPTEE',
		'REFUSEE',
		'ANNULEE',
		'AFFECTEE',
		'RECUPEREE',
		'EN_TRANSIT',
		'LIVREE',
		'ECHEC',
	];

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function lister(): void
	{
		$query = $this->app->request()->query;
		$pageParam = $query->page;
		$limiteParam = $query->limite;
		$etatParam = $query->etat;

		if (
			($pageParam !== null && (!is_scalar($pageParam) || !ctype_digit((string) $pageParam) || (int) $pageParam < 1)) ||
			($limiteParam !== null && (!is_scalar($limiteParam) || !ctype_digit((string) $limiteParam) || (int) $limiteParam < 1))
		) {
			$this->erreur('Les paramètres page et limite doivent être des entiers positifs.', 'PARAMETRES_INVALIDES', 400);
			return;
		}

		$etat = is_string($etatParam) ? strtoupper(trim($etatParam)) : null;
		if ($etatParam !== null && (!is_string($etatParam) || !in_array($etat, self::ETATS, true))) {
			$this->erreur('L’état demandé est invalide.', 'ETAT_INVALIDE', 400, ['etat' => 'valeur non autorisée']);
			return;
		}

		$page = $pageParam === null ? 1 : (int) $pageParam;
		$limite = $limiteParam === null ? 10 : min(100, (int) $limiteParam);
		$modele = new DemandeLivraison($this->app->db());
		$donnees = $modele->obtenirTous($etat, $limite, ($page - 1) * $limite);
		$total = $modele->compter($etat);

		$this->app->json([
			'data' => array_map([PresentateurLivraisonV2::class, 'presenter'], $donnees),
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
		]);
	}

	public function lire(int $id): void
	{
		$demande = (new DemandeLivraison($this->app->db()))->obtenirParId($id);
		if ($demande === null) {
			$this->erreur('Livraison introuvable.', 'RESSOURCE_INTROUVABLE', 404);
			return;
		}

		$this->app->json(PresentateurLivraisonV2::presenter($demande));
	}

	private function erreur(string $message, string $code, int $statut, array $champs = []): void
	{
		$this->app->json([
			'erreur' => ['code' => $code, 'message' => $message, 'champs' => (object) $champs],
		], $statut);
	}
}
