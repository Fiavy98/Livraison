<?php

namespace app\controllers;

use app\services\OptionsListe;

class ControleurLivreur extends ControleurBase
{
    public function tableauDeBord(): void
    {
        $utilisateur = $_SESSION['utilisateur'] ?? null;
        $idLivreur = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
        if ($idLivreur <= 0) {
            $this->error(403);
            return;
        }
        $statistiques = $this->app->db()->prepare(
            "SELECT
				COALESCE(SUM(CASE WHEN d.etat = 'AFFECTEE' THEN 1 ELSE 0 END), 0) AS pending,
				COALESCE(SUM(CASE WHEN d.etat IN ('RECUPEREE', 'EN_TRANSIT') THEN 1 ELSE 0 END), 0) AS active,
				COALESCE(SUM(CASE WHEN d.etat IN ('LIVREE', 'ECHEC') THEN 1 ELSE 0 END), 0) AS done
			 FROM affectations_livraison a
			 JOIN demandes_livraison d ON d.id = a.id_demande_livraison
			 WHERE a.id_livreur = ? AND a.est_active = 1",
        );
        $statistiques->execute([$idLivreur]);
        $stats = $statistiques->fetch(\PDO::FETCH_ASSOC);
        $missions = $this->app->db()->prepare(
            'SELECT d.id, d.code_suivi AS tracking_code, d.nom_destinataire AS recipient_name,
			 d.adresse_destination AS destination_address, d.etat AS status,
			 d.date_creation AS created_at, u.nom AS courier_name
			 FROM affectations_livraison a
			 JOIN demandes_livraison d ON d.id = a.id_demande_livraison
			 JOIN utilisateurs u ON u.id = a.id_livreur
			 WHERE a.id_livreur = ? AND a.est_active = 1
			 ORDER BY a.date_affectation DESC, a.id DESC LIMIT 10',
        );
        $missions->execute([$idLivreur]);
        $rows = $missions->fetchAll(\PDO::FETCH_ASSOC);
        $nomLivreur = $utilisateur['nom'] ?? '';
        $this->render(
            'livreur/tableau_de_bord',
            'Tableau de bord',
            'courier',
            compact('stats', 'rows', 'nomLivreur'),
        );
    }
    public function listeMissions(): void
    {
        $this->afficherMissions(false);
    }

    private function afficherMissions(bool $historique): void
    {
        $options = new OptionsListe($this->app->request()->query, OptionsListe::LIVRAISONS);
        $utilisateur = $_SESSION['utilisateur'] ?? null;
        $idLivreur = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
        if ($idLivreur <= 0) {
            $this->error(403);
            return;
        }

        $query = $this->app->request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? trim($query->statut) : '';
        $etats = [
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
        if ($historique) {
            $sql .= " AND d.etat IN ('LIVREE', 'ECHEC')";
        }

        if ($search !== '') {
            $sql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $terme = '%' . $search . '%';
            array_push($params, $terme, $terme, $terme);
        }
        if ($status !== '') {
            $sql .= ' AND d.etat = ?';
            $params[] = $status;
        }
        $options->filtrerDates($sql, $params);
        $count = $this->app->db()->prepare('SELECT COUNT(*) FROM (' . $sql . ') missions');
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = is_scalar($query->page) ? (int) $query->page : 1;
        $page = min($totalPages, max(1, $page));
        $offset = ($page - 1) * $perPage;
        $sql .= $options->ordreSql() . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

        $statement = $this->app->db()->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $nomLivreur = $utilisateur['nom'] ?? '';

        $titre = $historique ? 'Historique de mes missions' : 'Mes missions';
        $this->render(
            'livreur/liste_missions',
            $titre,
            'courier',
            compact(
                'rows',
                'search',
                'status',
                'nomLivreur',
                'page',
                'perPage',
                'totalRows',
                'totalPages',
            ) + $options->vue($search, $status),
        );
    }
    public function detailMission($id): void
    {
        $utilisateur = $_SESSION['utilisateur'] ?? null;
        $idLivreur = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
        if ($idLivreur <= 0) {
            $this->error(403);
            return;
        }

        // La demande et l'affectation doivent appartenir au livreur connecté.
        $statement = $this->app->db()->prepare(
            'SELECT d.id, d.code_suivi AS tracking_code,
			        d.adresse_collecte AS pickup_address,
			        d.adresse_destination AS destination_address,
			        d.nom_destinataire AS recipient_name,
			        d.telephone_destinataire AS recipient_phone,
			        d.description_colis AS package_description,
			        d.poids AS weight, d.etat AS status,
			        d.date_creation AS created_at,
			        client.nom AS client_name, livreur.nom AS courier_name
			 FROM demandes_livraison d
			 JOIN affectations_livraison a ON a.id_demande_livraison = d.id
			 JOIN utilisateurs client ON client.id = d.id_client
			 JOIN utilisateurs livreur ON livreur.id = a.id_livreur
			 WHERE d.id = ? AND a.id_livreur = ? AND a.est_active = 1
			 LIMIT 1',
        );
        $statement->execute([(int) $id, $idLivreur]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            $this->error(404);
            return;
        }

        $historique = $this->app->db()->prepare(
            'SELECT nouvel_etat AS status, date_changement AS date, commentaire AS note
			 FROM historique_etats_livraison
			 WHERE id_demande_livraison = ?
			 ORDER BY date_changement ASC, id ASC',
        );
        $historique->execute([(int) $id]);
        $row['history'] = $historique->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('livreur/detail_mission', 'Détail ' . $row['tracking_code'], 'courier', [
            'row' => $row,
        ]);
    }
    private const TRANSITIONS_MISSION = [
        'AFFECTEE' => ['RECUPEREE'],
        'RECUPEREE' => ['EN_TRANSIT'],
        'EN_TRANSIT' => ['LIVREE', 'ECHEC'],
    ];

    private function missionAffectee(int $id): ?array
    {
        $idLivreur = (int) ($_SESSION['utilisateur']['id'] ?? 0);
        $statement = $this->app->db()->prepare(
            'SELECT d.id, d.code_suivi AS tracking_code, d.etat AS status
			 FROM demandes_livraison d
			 JOIN affectations_livraison a ON a.id_demande_livraison = d.id
			 WHERE d.id = ? AND a.id_livreur = ? AND a.est_active = 1',
        );
        $statement->execute([$id, $idLivreur]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function mettreAJourMission($id): void
    {
        $row = $this->missionAffectee((int) $id);
        if ($row === null) {
            $this->error(404);
            return;
        }
        $nextStatuses = self::TRANSITIONS_MISSION[$row['status']] ?? [];
        if (!$nextStatuses) {
            $this->app->redirect('/livreur/missions/' . (int) $id);
            return;
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $this->render(
            'livreur/mise_a_jour_mission',
            'Mettre à jour la mission',
            'courier',
            compact('row', 'nextStatuses'),
        );
    }

    public function enregistrerAvancement($id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data;
        if (
            !is_string($data->csrf_token) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $data->csrf_token)
        ) {
            $this->error(403);
            return;
        }
        $row = $this->missionAffectee($id);
        if ($row === null) {
            $this->error(404);
            return;
        }
        $status = is_string($data->status) ? $data->status : '';
        $note = is_string($data->note) ? trim($data->note) : '';
        $received = is_string($data->received_by_name) ? trim($data->received_by_name) : '';
        $delivered = is_string($data->delivered_at) ? trim($data->delivered_at) : '';
        $reason = is_string($data->failure_reason) ? trim($data->failure_reason) : '';
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $delivered);
        $validDate = $date !== false && $date->format('Y-m-d\TH:i') === $delivered;
        if (
            !in_array($status, self::TRANSITIONS_MISSION[$row['status']] ?? [], true) ||
            ($status === 'LIVREE' && ($received === '' || !$validDate)) ||
            ($status === 'ECHEC' && $reason === '')
        ) {
            $this->app->redirect('/livreur/missions/' . $id . '/maj?erreur=validation');
            return;
        }

        $db = $this->app->db();
        $idLivreur = (int) $_SESSION['utilisateur']['id'];
        try {
            $db->beginTransaction();
            $update = $db->prepare(
                'UPDATE demandes_livraison SET etat = ?, date_modification = CURRENT_TIMESTAMP
				 WHERE id = ? AND etat = ? AND EXISTS
				 (SELECT 1 FROM affectations_livraison WHERE id_demande_livraison = ? AND id_livreur = ? AND est_active = 1)',
            );
            $update->execute([$status, $id, $row['status'], $id, $idLivreur]);
            if ($update->rowCount() !== 1) {
                throw new \RuntimeException('Mission modifiée ou inaccessible.');
            }
            $history = $db->prepare(
                'INSERT INTO historique_etats_livraison
				 (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
				 VALUES (?, ?, ?, ?, ?)',
            );
            $history->execute([
                $id,
                $row['status'],
                $status,
                $idLivreur,
                $note !== '' ? $note : null,
            ]);
            if (in_array($status, ['LIVREE', 'ECHEC'], true)) {
                $result = $db->prepare(
                    'INSERT INTO resultats_livraison
					 (id_demande_livraison, nom_personne_reception, motif_echec, date_livraison)
					 VALUES (?, ?, ?, ?)',
                );
                $result->execute([
                    $id,
                    $status === 'LIVREE' ? $received : null,
                    $status === 'ECHEC' ? $reason : null,
                    $status === 'LIVREE' ? $date->format('Y-m-d H:i:s') : null,
                ]);
            }
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log((string) $exception);
            $this->app->redirect('/livreur/missions/' . $id . '/maj?erreur=serveur');
            return;
        }
        $this->app->redirect('/livreur/missions/' . $id . '?succes=etat');
    }
    public function confirmerCollecte($id): void
    {
        $this->mettreAJourMission($id);
    }
    public function demarrerTransport($id): void
    {
        $this->mettreAJourMission($id);
    }
    public function confirmerLivraison($id): void
    {
        $this->mettreAJourMission($id);
    }
    public function signalerEchec($id): void
    {
        $this->mettreAJourMission($id);
    }
    public function historiqueMissions(): void
    {
        $this->afficherMissions(true);
    }
}
