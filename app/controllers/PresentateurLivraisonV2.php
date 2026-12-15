<?php

namespace app\controllers;

/** Présentation des demandes de livraison dans le contrat de réponse v2. */
class PresentateurLivraisonV2
{
	public static function presenter(array $demande): array
	{
		return [
			'id' => (int) $demande['id'],
			'code_suivi' => $demande['code_suivi'],
			'id_client' => (int) $demande['id_client'],
			'adresse_collecte' => $demande['adresse_collecte'],
			'adresse_destination' => $demande['adresse_destination'],
			'nom_destinataire' => $demande['nom_destinataire'],
			'telephone_destinataire' => $demande['telephone_destinataire'],
			'description_colis' => $demande['description_colis'],
			'poids' => $demande['poids'] === null ? null : (float) $demande['poids'],
			'date_souhaitee' => $demande['date_souhaitee'],
			'commentaire' => $demande['commentaire'],
			'etat' => $demande['etat'],
			'cree_le' => $demande['date_creation'],
			'modifie_le' => $demande['date_modification'],
		];
	}
}
