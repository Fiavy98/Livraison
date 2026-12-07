<?php

namespace app\controllers;

class ControleurGestion extends ControleurBase
{
	public function tableauDeBord(): void { parent::dashboard('management'); }
	public function listeDemandes(): void 
	{ 
	$sql = '
    SELECT
        d.id,
        d.code_suivi AS tracking_code,
        d.nom_destinataire AS recipient_name,
        d.adresse_destination AS destination_address,
        d.etat AS status,
        d.date_creation AS created_at,
        u.nom AS courier_name
    FROM demandes_livraison d
    LEFT JOIN affectations_livraison a
        ON a.id_demande_livraison = d.id
        AND a.est_active = 1
    LEFT JOIN utilisateurs u
        ON u.id = a.id_livreur
    ORDER BY d.date_creation DESC, d.id DESC
';

		$statement = $this->app->db()->query($sql);
		$rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

		$this ->render
		('gestion/liste_demandes',
		'Demandes a traiter',
		'management',
		[
			'rows' => $rows,
			'search' =>'',
			'status'=>'',
		]

		);
	}
	public function detailDemande($id): void
{
    $sql = '
        SELECT
            d.id,
            d.code_suivi AS tracking_code,
            d.adresse_collecte AS pickup_address,
            d.adresse_destination AS destination_address,
            d.nom_destinataire AS recipient_name,
            d.telephone_destinataire AS recipient_phone,
            d.description_colis AS package_description,
            d.poids AS weight,
            d.etat AS status,
            d.date_creation AS created_at,
            client.nom AS client_name,
            livreur.nom AS courier_name
        FROM demandes_livraison d
        JOIN utilisateurs client
            ON client.id = d.id_client
        LEFT JOIN affectations_livraison a
            ON a.id_demande_livraison = d.id
            AND a.est_active = 1
        LEFT JOIN utilisateurs livreur
            ON livreur.id = a.id_livreur
        WHERE d.id = ?
    ';

    $statement = $this->app->db()->prepare($sql);
    $statement->execute([(int) $id]);
    $row = $statement->fetch(\PDO::FETCH_ASSOC);

    if ($row === false) {
        $this->error(404);
        return;
    }

    $sqlHistorique = '
        SELECT
            nouvel_etat AS status,
            date_changement AS date,
            commentaire AS note
        FROM historique_etats_livraison
        WHERE id_demande_livraison = ?
        ORDER BY date_changement ASC, id ASC
    ';

    $historique = $this->app->db()->prepare($sqlHistorique);
    $historique->execute([(int) $id]);
    $row['history'] = $historique->fetchAll(\PDO::FETCH_ASSOC);

    $this->render(
        'gestion/detail_demande',
        'Détail ' . $row['tracking_code'],
        'management',
        ['row' => $row]
    );
}
	public function accepterDemande($id): void { parent::detail('management', $id); }
	public function refuserDemande($id): void { parent::detail('management', $id); }
	public function listeLivreurs(): void { parent::couriers(); }
	public function affecterLivreur($id): void { parent::assignment($id); }
	public function listeLivraisons(): void { parent::deliveries('management', true); }
	public function historiqueLivraisons(): void { parent::deliveries('management', true); }
}
