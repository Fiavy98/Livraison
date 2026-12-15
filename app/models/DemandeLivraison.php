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

	/** Retourne les erreurs de validation indexées par nom de champ. */
	public static function valider(array $donnees, bool $creation = false): array
	{
		$erreurs = [];
		$obligatoires = [
			'adresse_collecte' => 500,
			'adresse_destination' => 500,
			'nom_destinataire' => 100,
			'telephone_destinataire' => 30,
			'description_colis' => 1000,
		];

		foreach ($obligatoires as $champ => $longueurMax) {
			$valeur = isset($donnees[$champ]) && is_scalar($donnees[$champ])
				? trim((string) $donnees[$champ])
				: '';
			if ($valeur === '') {
				$erreurs[$champ] = 'obligatoire';
			} elseif (mb_strlen($valeur) > $longueurMax) {
				$erreurs[$champ] = 'trop long';
			}
		}

		$idClient = $donnees['id_client'] ?? null;
		if (($creation && $idClient === null) || ($idClient !== null && (!is_scalar($idClient) || filter_var($idClient, FILTER_VALIDATE_INT) === false || (int) $idClient < 1))) {
			$erreurs['id_client'] = 'identifiant client positif attendu';
		}

		$telephone = isset($donnees['telephone_destinataire']) && is_scalar($donnees['telephone_destinataire'])
			? trim((string) $donnees['telephone_destinataire'])
			: '';
		if ($telephone !== '' && !preg_match('/^[0-9+(). -]{7,30}$/', $telephone)) {
			$erreurs['telephone_destinataire'] = 'format invalide';
		}

		if (array_key_exists('poids', $donnees) && $donnees['poids'] !== null && $donnees['poids'] !== '') {
			if (!is_scalar($donnees['poids']) || !is_numeric($donnees['poids']) || (float) $donnees['poids'] <= 0) {
				$erreurs['poids'] = 'nombre positif attendu';
			}
		}

		$date = $donnees['date_souhaitee'] ?? '';
		if ($date !== '' && (!is_string($date) || !self::dateValide($date))) {
			$erreurs['date_souhaitee'] = 'date au format AAAA-MM-JJ attendue';
		}

		if (array_key_exists('commentaire', $donnees)) {
			if (!is_scalar($donnees['commentaire']) && $donnees['commentaire'] !== null) {
				$erreurs['commentaire'] = 'texte attendu';
			} elseif (mb_strlen((string) ($donnees['commentaire'] ?? '')) > 500) {
				$erreurs['commentaire'] = 'trop long';
			}
		}

		if (array_key_exists('etat', $donnees)) {
			$erreurs['etat'] = 'utilisez la route de changement d’état dédiée';
		}

		return $erreurs;
	}

	private static function dateValide(string $date): bool
	{
		$dateParsee = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
		$erreursDate = \DateTimeImmutable::getLastErrors();

		return $dateParsee !== false &&
			$dateParsee->format('Y-m-d') === $date &&
			($erreursDate === false || ($erreursDate['warning_count'] === 0 && $erreursDate['error_count'] === 0));
	}
	public function clientExiste(int $idClient): bool
	{
		$requete = $this->db->prepare(
			"SELECT 1 FROM utilisateurs WHERE id = :id AND role = 'CLIENT' AND est_actif = 1 LIMIT 1",
		);
		$requete->bindValue(':id', $idClient, \PDO::PARAM_INT);
		$requete->execute();

		return $requete->fetchColumn() !== false;
	}

	public function creer(array $donnees, int $acteurId): int
	{
		$idClient = (int) $donnees['id_client'];
		if (!$this->clientExiste($idClient)) {
			throw new \InvalidArgumentException('Le client indiqué est introuvable ou inactif.');
		}

		do {
			$code = 'LIV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
			$verification = $this->db->prepare('SELECT 1 FROM ' . self::TABLE . ' WHERE code_suivi = ? LIMIT 1');
			$verification->execute([$code]);
		} while ($verification->fetchColumn() !== false);

		$this->db->beginTransaction();
		try {
			$requete = $this->db->prepare(
				'INSERT INTO ' . self::TABLE . '
				 (code_suivi, id_client, adresse_collecte, adresse_destination,
				  nom_destinataire, telephone_destinataire, description_colis,
				  poids, date_souhaitee, commentaire, etat)
				 VALUES (:code, :client, :collecte, :destination, :destinataire,
				  :telephone, :description, :poids, :date, :commentaire, \'EN_ATTENTE\')',
			);
			$requete->execute([
				':code' => $code,
				':client' => $idClient,
				':collecte' => trim((string) $donnees['adresse_collecte']),
				':destination' => trim((string) $donnees['adresse_destination']),
				':destinataire' => trim((string) $donnees['nom_destinataire']),
				':telephone' => trim((string) $donnees['telephone_destinataire']),
				':description' => trim((string) $donnees['description_colis']),
				':poids' => ($donnees['poids'] ?? '') === '' ? null : (float) $donnees['poids'],
				':date' => ($donnees['date_souhaitee'] ?? '') === '' ? null : $donnees['date_souhaitee'],
				':commentaire' => trim((string) ($donnees['commentaire'] ?? '')) ?: null,
			]);
			$id = (int) $this->db->lastInsertId();
			$historique = $this->db->prepare(
				'INSERT INTO historique_etats_livraison
				 (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
				 VALUES (?, NULL, \'EN_ATTENTE\', ?, ?)',
			);
			$historique->execute([$id, $acteurId, 'Demande créée via API.']);
			$this->db->commit();

			return $id;
		} catch (\Throwable $exception) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $exception;
		}
	}

	public function modifier(int $id, array $donnees): bool
	{
		if (isset($donnees['id_client']) && !$this->clientExiste((int) $donnees['id_client'])) {
			throw new \InvalidArgumentException('Le client indiqué est introuvable ou inactif.');
		}

		$requete = $this->db->prepare(
			'UPDATE ' . self::TABLE . '
			 SET id_client = :client,
			     adresse_collecte = :collecte,
			     adresse_destination = :destination,
			     nom_destinataire = :destinataire,
			     telephone_destinataire = :telephone,
			     description_colis = :description,
			     poids = :poids,
			     date_souhaitee = :date,
			     commentaire = :commentaire,
			     date_modification = CURRENT_TIMESTAMP
			 WHERE id = :id AND deleted_at IS NULL',
		);
		$requete->execute([
			':client' => (int) $donnees['id_client'],
			':collecte' => trim((string) $donnees['adresse_collecte']),
			':destination' => trim((string) $donnees['adresse_destination']),
			':destinataire' => trim((string) $donnees['nom_destinataire']),
			':telephone' => trim((string) $donnees['telephone_destinataire']),
			':description' => trim((string) $donnees['description_colis']),
			':poids' => ($donnees['poids'] ?? '') === '' ? null : (float) $donnees['poids'],
			':date' => ($donnees['date_souhaitee'] ?? '') === '' ? null : $donnees['date_souhaitee'],
			':commentaire' => trim((string) ($donnees['commentaire'] ?? '')) ?: null,
			':id' => $id,
		]);

		return $requete->rowCount() > 0;
	}

	public function supprimer(int $id): bool
	{
		$requete = $this->db->prepare(
			'UPDATE ' . self::TABLE . ' SET deleted_at = CURRENT_TIMESTAMP, date_modification = CURRENT_TIMESTAMP
			 WHERE id = :id AND deleted_at IS NULL',
		);
		$requete->execute([':id' => $id]);

		return $requete->rowCount() > 0;
	}
}
