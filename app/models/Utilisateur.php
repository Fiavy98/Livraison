<?php

namespace app\models;

class Utilisateur
{
	public const TABLE = 'utilisateurs';

	public function obtenirTous() { /* TODO : requête de lecture de tous les utilisateurs. */ }
	public function obtenirParId($id) { /* TODO : requête de lecture par identifiant. */ }
	public function creer($donnees) { /* TODO : requête de création. */ }
	public function modifier($id, $donnees) { /* TODO : requête de modification. */ }
	public function supprimer($id) { /* TODO : requête de suppression. */ }
}
