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
		if ($page - 1 > intdiv(PHP_INT_MAX, $limite)) {
			$this->erreur('Le numéro de page est trop élevé.', 'PARAMETRES_INVALIDES', 400, [
				'page' => 'valeur trop élevée',
			]);
			return;
		}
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

	public function creer(): void
	{
		$donnees = $this->lireJson();
		if ($donnees === null) {
			$this->erreur('Corps JSON invalide.', 'JSON_INVALIDE', 400);
			return;
		}

		$erreurs = DemandeLivraison::validerApi($donnees, true);
		if ($erreurs !== []) {
			$this->erreur('Les données envoyées sont invalides.', 'VALIDATION', 400, $erreurs);
			return;
		}

		$modele = new DemandeLivraison($this->app->db());
		if (!$modele->clientExiste((int) $donnees['id_client'])) {
			$this->erreur('Le client indiqué est introuvable ou inactif.', 'VALIDATION', 400, [
				'id_client' => 'client introuvable ou inactif',
			]);
			return;
		}

		$id = $modele->creerPourApi($donnees, (int) ($_SESSION['utilisateur']['id'] ?? 0));
		$this->app->response()->header('Location', '/api/v2/livraisons/' . $id);
		$this->app->json(PresentateurLivraisonV2::presenter($modele->obtenirParId($id)), 201);
	}

	public function modifier(int $id): void
	{
		$modele = new DemandeLivraison($this->app->db());
		if ($modele->obtenirParId($id) === null) {
			$this->erreur('Livraison introuvable.', 'RESSOURCE_INTROUVABLE', 404);
			return;
		}

		$donnees = $this->lireJson();
		if ($donnees === null) {
			$this->erreur('Corps JSON invalide.', 'JSON_INVALIDE', 400);
			return;
		}

		$erreurs = DemandeLivraison::validerApi($donnees, true);
		if ($erreurs !== []) {
			$this->erreur('Les données envoyées sont invalides.', 'VALIDATION', 400, $erreurs);
			return;
		}
		if (!$modele->clientExiste((int) $donnees['id_client'])) {
			$this->erreur('Le client indiqué est introuvable ou inactif.', 'VALIDATION', 400, [
				'id_client' => 'client introuvable ou inactif',
			]);
			return;
		}

		$modele->modifierPourApi($id, $donnees);
		$this->app->json(PresentateurLivraisonV2::presenter($modele->obtenirParId($id)));
	}

	public function supprimer(int $id): void
	{
		$modele = new DemandeLivraison($this->app->db());
		if (!$modele->supprimerPourApi($id)) {
			$this->erreur('Livraison introuvable.', 'RESSOURCE_INTROUVABLE', 404);
			return;
		}

		$this->app->response()->status(204);
	}

	private function lireJson(): ?array
	{
		$donnees = json_decode($this->app->request()->getBody(), true);
		return is_array($donnees) ? $donnees : null;
	}

	private function erreur(string $message, string $code, int $statut, array $champs = []): void
	{
		$this->app->json([
			'erreur' => ['code' => $code, 'message' => $message, 'champs' => (object) $champs],
		], $statut);
	}
}
