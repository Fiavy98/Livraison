<?php

namespace app\controllers;

class ControleurAuthentification extends ControleurBase
{
	public function accueil(): void { parent::home(); }
	public function inscription(): void { parent::auth('register'); }
	public function connexion(): void { parent::auth('login'); }
	public function composants(): void { parent::components(); }

	public function traiterConnexion(): void
	{
		$email = trim((string) $this->app->request()->data->email);
		$password = (string) $this->app->request()->data->password;

		if ($email === '' || $password === '') {
			$this->app->redirect('/connexion?erreur=identifiants');
			return;
		}

		try {
			$statement = $this->app->db()->prepare(
				'SELECT id, nom, courriel, mot_de_passe_chiffre, role, est_actif
				 FROM utilisateurs WHERE courriel = ? LIMIT 1'
			);
			$statement->execute([$email]);
			$utilisateur = $statement->fetch();
		} catch (\Throwable $exception) {
			$utilisateur = false;
		}

		if ($utilisateur === false
			|| (int) $utilisateur['est_actif'] !== 1
			|| !password_verify($password, $utilisateur['mot_de_passe_chiffre'])) {
			$this->app->redirect('/connexion?erreur=identifiants');
			return;
		}

		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}
		$_SESSION['utilisateur'] = $utilisateur;

		$role = strtoupper((string) $utilisateur['role']);
		$destinations = [
			'CLIENT' => '/client',
			'GESTIONNAIRE' => '/gestion',
			'LIVREUR' => '/livreur/missions',
			'ADMINISTRATEUR' => '/gestion',
		];

		$this->app->redirect($destinations[$role] ?? '/connexion?erreur=role');
	}
}
