<?php

namespace app\controllers;

use app\services\OptionsListe;

class ControleurDemandeLivraison extends ControleurBase
{
    public function nouvelleDemande(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->render('client/nouvelle_livraison', 'Nouvelle demande de livraison', 'client');
    }

    public function creerDemande(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        if ($userId <= 0) {
            $this->app->redirect('/erreurs/403', 403);
            return;
        }

        $collecte = trim((string) $this->app->request()->data->pickup_address);
        $destination = trim((string) $this->app->request()->data->destination_address);
        $destinataire = trim((string) $this->app->request()->data->recipient_name);
        $telephone = trim((string) $this->app->request()->data->recipient_phone);
        $description = trim((string) $this->app->request()->data->package_description);
        $poids = trim((string) $this->app->request()->data->weight);
        $dateSouhaitee = trim((string) $this->app->request()->data->desired_date);
        $commentaire = trim((string) $this->app->request()->data->comment);

        if (
            $collecte === '' ||
            $destination === '' ||
            $destinataire === '' ||
            $telephone === '' ||
            $description === '' ||
            mb_strlen($collecte) > 500 ||
            mb_strlen($destination) > 500 ||
            mb_strlen($destinataire) > 100 ||
            mb_strlen($description) > 1000 ||
            mb_strlen($commentaire) > 500 ||
            !preg_match('/^[0-9+(). -]{7,30}$/', $telephone)
        ) {
            $this->app->redirect('/client/livraisons/nouvelle?erreur=champs');
            return;
        }

        $poidsValue = null;
        if ($poids !== '') {
            if (!is_numeric($poids) || (float) $poids <= 0) {
                $this->app->redirect('/client/livraisons/nouvelle?erreur=poids');
                return;
            }
            $poidsValue = (float) $poids;
        }
        $date =
            $dateSouhaitee !== ''
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dateSouhaitee)
                : false;
        if (
            $dateSouhaitee !== '' &&
            ($date === false || $date->format('Y-m-d') !== $dateSouhaitee)
        ) {
            $this->app->redirect('/client/livraisons/nouvelle?erreur=date');
            return;
        }

        $db = $this->app->db();
        try {
            $db->beginTransaction();
            do {
                $code = 'LIV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $check = $this->app
                    ->db()
                    ->prepare('SELECT id FROM demandes_livraison WHERE code_suivi = ? LIMIT 1');
                $check->execute([$code]);
            } while ($check->fetch() !== false);

            $statement = $this->app->db()->prepare(
                'INSERT INTO demandes_livraison
				 (code_suivi, id_client, adresse_collecte, adresse_destination,
				  nom_destinataire, telephone_destinataire, description_colis,
				  poids, date_souhaitee, commentaire, etat)
				 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            );
            $statement->execute([
                $code,
                $userId,
                $collecte,
                $destination,
                $destinataire,
                $telephone,
                $description,
                $poidsValue,
                $dateSouhaitee !== '' ? $dateSouhaitee : null,
                $commentaire !== '' ? $commentaire : null,
                'EN_ATTENTE',
            ]);

            $demandeId = (int) $this->app->db()->lastInsertId();
            $historique = $this->app->db()->prepare(
                'INSERT INTO historique_etats_livraison
				 (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
				 VALUES (?, NULL, ?, ?, ?)',
            );
            $historique->execute([
                $demandeId,
                'EN_ATTENTE',
                $userId,
                'Demande créée par le client.',
            ]);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/client/livraisons/nouvelle?erreur=serveur');
            return;
        }

        $this->app->redirect('/client/livraisons?succes=creee');
    }

    public function listeDemandesClient(): void
    {
        $options = new OptionsListe($this->app->request()->query, OptionsListe::LIVRAISONS);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        $query = $this->app->request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? strtoupper(trim($query->statut)) : '';

        $sql = 'SELECT d.*, u.nom AS client_name
			FROM demandes_livraison d
			JOIN utilisateurs u ON u.id = d.id_client
			WHERE d.id_client = ?';
        $params = [$userId];

        if (
            in_array(
                $status,
                [
                    'EN_ATTENTE',
                    'ACCEPTEE',
                    'REFUSEE',
                    'ANNULEE',
                    'AFFECTEE',
                    'RECUPEREE',
                    'EN_TRANSIT',
                    'LIVREE',
                    'ECHEC',
                ],
                true,
            )
        ) {
            $sql .= ' AND d.etat = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $needle = '%' . $search . '%';
            $params[] = $needle;
            $params[] = $needle;
            $params[] = $needle;
        }
        $countSql = 'SELECT COUNT(*) FROM demandes_livraison d WHERE d.id_client = ?';
        $countParams = [$userId];
        if (
            in_array(
                $status,
                [
                    'EN_ATTENTE',
                    'ACCEPTEE',
                    'REFUSEE',
                    'ANNULEE',
                    'AFFECTEE',
                    'RECUPEREE',
                    'EN_TRANSIT',
                    'LIVREE',
                    'ECHEC',
                ],
                true,
            )
        ) {
            $countSql .= ' AND d.etat = ?';
            $countParams[] = $status;
        }
        if ($search !== '') {
            $countSql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $needle = '%' . $search . '%';
            $countParams[] = $needle;
            $countParams[] = $needle;
            $countParams[] = $needle;
        }
        $options->filtrerDates($sql, $params);
        $options->filtrerDates($countSql, $countParams);
        $countStatement = $this->app->db()->prepare($countSql);
        $countStatement->execute($countParams);
        $totalRows = (int) $countStatement->fetchColumn();

        $perPage = 10;
        $page = max(1, is_scalar($query->page) ? (int) $query->page : 1);
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql .= $options->ordreSql() . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $statement = $this->app->db()->prepare($sql);
        $statement->execute($params);
        $rows = [];
        foreach ($statement->fetchAll() as $row) {
            $rows[] = $this->normaliserDemande($row);
        }

        $this->render(
            'client/liste_livraisons',
            'Mes livraisons',
            'client',
            compact('rows', 'search', 'status', 'page', 'totalPages', 'totalRows', 'perPage') +
                $options->vue($search, $status),
        );
    }

    public function detailDemandeClient($id): void
    {
        $row = $this->trouverDemandeClient((int) $id);
        if ($row === null) {
            return;
        }
        $this->render(
            'client/detail_livraison',
            'Détail de la livraison',
            'client',
            compact('row'),
        );
    }

    public function annulerDemande($id): void
    {
        $row = $this->trouverDemandeClient((int) $id);
        if ($row === null) {
            return;
        }
        if (($row['status'] ?? '') !== 'EN_ATTENTE') {
            $this->app->redirect('/client/livraisons/' . (int) $id . '?erreur=annulation');
            return;
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        try {
            $this->app->db()->beginTransaction();
            $update = $this->app->db()->prepare(
                'UPDATE demandes_livraison
				 SET etat = ?, date_modification = CURRENT_TIMESTAMP
				 WHERE id = ? AND id_client = ? AND etat = ?',
            );
            $update->execute(['ANNULEE', (int) $id, $userId, 'EN_ATTENTE']);

            if ($update->rowCount() === 1) {
                $historique = $this->app->db()->prepare(
                    'INSERT INTO historique_etats_livraison
					 (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
					 VALUES (?, ?, ?, ?, ?)',
                );
                $historique->execute([
                    (int) $id,
                    'EN_ATTENTE',
                    'ANNULEE',
                    $userId,
                    'Demande annulée par le client.',
                ]);
            }
            if ($update->rowCount() === 1) {
                \app\services\JournalAudit::enregistrer($this->app, 'demande_annulee', 'demande_livraison', (int) $id);
            }
            $this->app->db()->commit();
        } catch (\Throwable $exception) {
            if ($this->app->db()->inTransaction()) {
                $this->app->db()->rollBack();
            }
            $this->app->redirect('/client/livraisons/' . (int) $id . '?erreur=serveur');
            return;
        }

        $this->app->redirect('/client/livraisons/' . (int) $id . '?annulation=succes');
    }

    public function supprimerDemande($id): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        $demandeId = (int) $id;
        $db = $this->app->db();

        try {
            $db->beginTransaction();
            $verification = $db->prepare(
                'SELECT etat FROM demandes_livraison WHERE id = ? AND id_client = ? LIMIT 1',
            );
            $verification->execute([$demandeId, $userId]);
            $etat = $verification->fetchColumn();
            if ($etat === false) {
                $db->rollBack();
                $this->error(404);
                return;
            }
            if ($etat !== 'EN_ATTENTE') {
                $db->rollBack();
                $this->app->redirect('/client/livraisons/' . $demandeId . '?erreur=suppression');
                return;
            }

            foreach (['affectations_livraison', 'historique_etats_livraison', 'resultats_livraison'] as $table) {
                $suppressionLiee = $db->prepare(
                    'DELETE FROM ' . $table . ' WHERE id_demande_livraison = ?',
                );
                $suppressionLiee->execute([$demandeId]);
            }
            $suppression = $db->prepare(
                'DELETE FROM demandes_livraison WHERE id = ? AND id_client = ? AND etat = ?',
            );
            $suppression->execute([$demandeId, $userId, 'EN_ATTENTE']);
            if ($suppression->rowCount() !== 1) {
                throw new \RuntimeException('La demande a changé pendant sa suppression.');
            }
            \app\services\JournalAudit::enregistrer($this->app, 'demande_supprimee', 'demande_livraison', $demandeId);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/client/livraisons/' . $demandeId . '?erreur=suppression');
            return;
        }

        $this->app->redirect('/client/livraisons?succes=supprimee');
    }

    private function trouverDemandeClient(int $id): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        $statement = $this->app->db()->prepare(
            'SELECT d.*, u.nom AS client_name
			 FROM demandes_livraison d
			 JOIN utilisateurs u ON u.id = d.id_client
			 WHERE d.id = ? AND d.id_client = ? LIMIT 1',
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();
        if ($row === false) {
            $this->error(404);
            return null;
        }
        return $this->normaliserDemande($row);
    }

    private function normaliserDemande(array $row): array
    {
        $statement = $this->app->db()->prepare(
            'SELECT u.nom
			 FROM affectations_livraison a
			 JOIN utilisateurs u ON u.id = a.id_livreur
			 WHERE a.id_demande_livraison = ? AND a.est_active = 1 LIMIT 1',
        );
        $statement->execute([(int) $row['id']]);
        $livreur = $statement->fetch();

        $history = [];
        $historique = $this->app->db()->prepare(
            'Select nouvel_etat, date_changement, commentaire
			 FROM historique_etats_livraison
			 WHERE id_demande_livraison = ?
			 ORDER BY date_changement ASC, id ASC',
        );
        $historique->execute([(int) $row['id']]);
        foreach ($historique->fetchAll() as $event) {
            $history[] = [
                'status' => $event['nouvel_etat'],
                'date' => $event['date_changement'],
                'note' => $event['commentaire'] ?? '',
            ];
        }

        return [
            'id' => (int) $row['id'],
            'tracking_code' => $row['code_suivi'],
            'client_id' => (int) $row['id_client'],
            'client_name' => $row['client_name'],
            'pickup_address' => $row['adresse_collecte'],
            'destination_address' => $row['adresse_destination'],
            'recipient_name' => $row['nom_destinataire'],
            'recipient_phone' => $row['telephone_destinataire'],
            'package_description' => $row['description_colis'],
            'weight' => $row['poids'] !== null ? (float) $row['poids'] : '—',
            'status' => $row['etat'],
            'courier_name' => $livreur !== false ? $livreur['nom'] : null,
            'created_at' => $row['date_creation'],
            'history' => $history,
        ];
    }
}
