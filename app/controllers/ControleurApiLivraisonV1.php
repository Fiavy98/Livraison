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
		$this->app->json(array_map([PresentateurLivraisonV1::class, 'presenter'], $modele->obtenirTous()));
	}

	public function lire(int $id): void
	{
		$demande = (new DemandeLivraison($this->app->db()))->obtenirParId($id);
		if ($demande === null) {
			$this->app->json(['erreur' => 'Livraison introuvable'], 404);
			return;
		}

		$this->app->json(PresentateurLivraisonV1::presenter($demande));
	}

	public function creer(): void
	{
		$donnees = $this->lireJson();
		if ($donnees === null) {
			$this->erreur('Corps JSON invalide');
			return;
		}

		$erreurs = DemandeLivraison::validerApi($donnees, true);
		if ($erreurs !== []) {
			$this->erreur($this->messageErreurs($erreurs), 400);
			return;
		}

		$modele = new DemandeLivraison($this->app->db());
		if (!$modele->clientExiste((int) $donnees['id_client'])) {
			$this->erreur('id_client : client introuvable ou inactif', 400);
			return;
		}

		$id = $modele->creerPourApi($donnees, (int) ($_SESSION['utilisateur']['id'] ?? 0));
		$this->app->response()->header('Location', '/api/v1/livraisons/' . $id);
		$this->app->json(PresentateurLivraisonV1::presenter($modele->obtenirParId($id)), 201);
	}

	public function modifier(int $id): void
	{
		$modele = new DemandeLivraison($this->app->db());
		$actuelle = $modele->obtenirParId($id);
		if ($actuelle === null) {
			$this->erreur('Livraison introuvable', 404);
			return;
		}

		$donnees = $this->lireJson();
		if ($donnees === null) {
			$this->erreur('Corps JSON invalide');
			return;
		}

		$erreurs = DemandeLivraison::validerApi($donnees, true);
		if ($erreurs !== []) {
			$this->erreur($this->messageErreurs($erreurs), 400);
			return;
		}
		if (!$modele->clientExiste((int) $donnees['id_client'])) {
			$this->erreur('id_client : client introuvable ou inactif', 400);
			return;
		}

		$modele->modifierPourApi($id, $donnees);
		$this->app->json(PresentateurLivraisonV1::presenter($modele->obtenirParId($id)));
	}

	public function supprimer(int $id): void
	{
		$modele = new DemandeLivraison($this->app->db());
		if (!$modele->supprimerPourApi($id)) {
			$this->erreur('Livraison introuvable', 404);
			return;
		}

		$this->app->response()->status(204);
	}

	private function lireJson(): ?array
	{
		$donnees = json_decode($this->app->request()->getBody(), true);
		return is_array($donnees) ? $donnees : null;
	}

	private function messageErreurs(array $erreurs): string
	{
		$messages = [];
		foreach ($erreurs as $champ => $message) {
			$messages[] = $champ . ' : ' . $message;
		}
		return implode('; ', $messages);
	}

	private function erreur(string $message, int $statut = 400): void
	{
		$this->app->json(['erreur' => $message], $statut);
	}
}
