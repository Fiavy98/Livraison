<?php

namespace app\services;

use PDO;
use RuntimeException;
use Throwable;

class ServiceChangementEtatLivraison
{
	private const TRANSITIONS = [
		'EN_ATTENTE' => ['ACCEPTEE', 'REFUSEE', 'ANNULEE'],
		'ACCEPTEE' => ['AFFECTEE'],
		'AFFECTEE' => ['RECUPEREE'],
		'RECUPEREE' => ['EN_TRANSIT'],
		'EN_TRANSIT' => ['LIVREE', 'ECHEC'],
	];

	public function changer(PDO $base, int $idDemande, string $nouvelEtat, int $idUtilisateur, ?string $commentaire = null): void
	{
		$base->beginTransaction();
		try {
			$lecture = $base->prepare('SELECT etat FROM demandes_livraison WHERE deleted_at IS NULL AND id = ?');
			$lecture->execute([$idDemande]);
			$ancienEtat = $lecture->fetchColumn();
			if ($ancienEtat === false) {
				throw new RuntimeException('Demande de livraison introuvable.');
			}
			if (!in_array($nouvelEtat, self::TRANSITIONS[$ancienEtat] ?? [], true)) {
				throw new RuntimeException('Transition d’état de livraison interdite.');
			}

			$maj = $base->prepare('UPDATE demandes_livraison SET etat = ?, date_modification = CURRENT_TIMESTAMP WHERE deleted_at IS NULL AND id = ?');
			$maj->execute([$nouvelEtat, $idDemande]);
			$historique = $base->prepare(
				'INSERT INTO historique_etats_livraison (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire) VALUES (?, ?, ?, ?, ?)'
			);
			$historique->execute([$idDemande, $ancienEtat, $nouvelEtat, $idUtilisateur, $commentaire]);
			$base->commit();
		} catch (Throwable $exception) {
			if ($base->inTransaction()) {
				$base->rollBack();
			}
			throw $exception;
		}
	}
}
