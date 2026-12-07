<?php

namespace app\controllers;

class ControleurLivreur extends ControleurBase
{
	public function tableauDeBord(): void { parent::dashboard('courier'); }
	public function listeMissions(): void
	{
		$utilisateur = $_SESSION['utilisateur'] ?? null;
		$idLivreur = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
		if ($idLivreur <= 0) {
			$this->error(403);
			return;
		}

		$query = $this->app->request()->query;
		$search = is_string($query->q) ? trim($query->q) : '';
		$status = is_string($query->statut) ? trim($query->statut) : '';
		$etats = ['EN_ATTENTE', 'ACCEPTEE', 'REFUSEE', 'ANNULEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT', 'LIVREE', 'ECHEC'];
		if (!in_array($status, $etats, true)) {
			$status = '';
		}

		$sql = 'SELECT d.id, d.code_suivi AS tracking_code,
		               d.nom_destinataire AS recipient_name,
		               d.adresse_destination AS destination_address,
		               d.etat AS status, d.date_creation AS created_at,
		               u.nom AS courier_name
		        FROM affectations_livraison a
		        JOIN demandes_livraison d ON d.id = a.id_demande_livraison
		        JOIN utilisateurs u ON u.id = a.id_livreur
		        WHERE a.id_livreur = ? AND a.est_active = 1';
		$params = [$idLivreur];

		if ($search !== '') {
			$sql .= ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
			$terme = '%' . $search . '%';
			array_push($params, $terme, $terme, $terme);
		}
		if ($status !== '') {
			$sql .= ' AND d.etat = ?';
			$params[] = $status;
		}
		$sql .= ' ORDER BY d.date_creation DESC, d.id DESC';

		$statement = $this->app->db()->prepare($sql);
		$statement->execute($params);
		$rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
		$nomLivreur = $utilisateur['nom'] ?? '';

		$this->render('livreur/liste_missions', 'Mes missions', 'courier',
			compact('rows', 'search', 'status', 'nomLivreur'));
	}
	public function detailMission($id): void { parent::detail('courier', $id); }
	public function mettreAJourMission($id): void { parent::updateMission($id); }
	public function confirmerCollecte($id): void { parent::updateMission($id); }
	public function demarrerTransport($id): void { parent::updateMission($id); }
	public function confirmerLivraison($id): void { parent::updateMission($id); }
	public function signalerEchec($id): void { parent::updateMission($id); }
	public function historiqueMissions(): void { parent::deliveries('courier'); }
}
