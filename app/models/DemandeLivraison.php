<?php

namespace app\models;

class DemandeLivraison
{
	public const TABLE = 'demandes_livraison';
	private \PDO $db;

	public function __construct(\PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Retourne les demandes non supprimées, avec filtre et pagination facultatifs.
	 */
	public function obtenirTous(?string $etat = null, ?int $limite = null, int $decalage = 0): array
	{
		$sql = 'SELECT * FROM ' . self::TABLE . ' WHERE deleted_at IS NULL';
		$parametres = [];

		if ($etat !== null && $etat !== '') {
			$sql .= ' AND etat = :etat';
			$parametres[':etat'] = $etat;
		}

		if ($limite !== null) {
			$sql .= ' ORDER BY id LIMIT :limite OFFSET :decalage';
		} else {
			$sql .= ' ORDER BY id';
		}

		$requete = $this->db->prepare($sql);
		foreach ($parametres as $nom => $valeur) {
			$requete->bindValue($nom, $valeur, \PDO::PARAM_STR);
		}
		if ($limite !== null) {
			$requete->bindValue(':limite', max(1, $limite), \PDO::PARAM_INT);
			$requete->bindValue(':decalage', max(0, $decalage), \PDO::PARAM_INT);
		}
		$requete->execute();

		return $requete->fetchAll(\PDO::FETCH_ASSOC);
	}

	public function compter(?string $etat = null): int
	{
		$sql = 'SELECT COUNT(*) FROM ' . self::TABLE . ' WHERE deleted_at IS NULL';
		$requete = $this->db->prepare(
			$etat !== null && $etat !== '' ? $sql . ' AND etat = :etat' : $sql,
		);

		if ($etat !== null && $etat !== '') {
			$requete->bindValue(':etat', $etat, \PDO::PARAM_STR);
		}
		$requete->execute();

		return (int) $requete->fetchColumn();
	}

	public function obtenirParId(int $id): ?array
	{
		$requete = $this->db->prepare(
			'SELECT * FROM ' . self::TABLE . ' WHERE id = :id AND deleted_at IS NULL LIMIT 1',
		);
		$requete->bindValue(':id', $id, \PDO::PARAM_INT);
		$requete->execute();
		$demande = $requete->fetch(\PDO::FETCH_ASSOC);

		return $demande === false ? null : $demande;
	}
	public function creer($donnees) { /* TODO : requête de création. */ }
	public function modifier($id, $donnees) { /* TODO : requête de modification. */ }
	public function supprimer($id) { /* TODO : requête de suppression. */ }
}
