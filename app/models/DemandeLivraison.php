<?php

namespace app\models;

use app\services\Corbeille;
use app\services\OptionsListe;
use PDO;

class DemandeLivraison
{
    public const TABLE = 'demandes_livraison';

    private ?PDO $db = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    private function connexion(?PDO $db = null): PDO
    {
        $connexion = $db ?? $this->db;
        if (!$connexion instanceof PDO) {
            throw new \LogicException('Une connexion PDO est nécessaire pour cette opération.');
        }
        return $connexion;
    }

    private const LONGUEURS = [
        'adresse_collecte' => 500,
        'adresse_destination' => 500,
        'nom_destinataire' => 100,
        'telephone_destinataire' => 30,
        'description_colis' => 1000,
        'commentaire' => 500,
    ];

    /** Liste API, avec filtres facultatifs et pagination. */
    public function obtenirTous(?string $etat = null, ?int $limite = null, int $decalage = 0): array
    {
        $db = $this->connexion();
        $sql = 'SELECT * FROM ' . self::TABLE . ' WHERE deleted_at IS NULL';
        if ($etat !== null && $etat !== '') {
            $sql .= ' AND etat = :etat';
        }
        $sql .= ' ORDER BY id';
        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }
        $statement = $db->prepare($sql);
        if ($etat !== null && $etat !== '') {
            $statement->bindValue(':etat', $etat, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $statement->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
            $statement->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(?string $etat = null): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . self::TABLE . ' WHERE deleted_at IS NULL';
        if ($etat !== null && $etat !== '') {
            $sql .= ' AND etat = :etat';
        }
        $statement = $this->connexion()->prepare($sql);
        if ($etat !== null && $etat !== '') {
            $statement->bindValue(':etat', $etat, PDO::PARAM_STR);
        }
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function obtenirParId(int $id): ?array
    {
        $statement = $this->connexion()->prepare(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = :id AND deleted_at IS NULL LIMIT 1',
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function clientExiste(int $idClient): bool
    {
        $statement = $this->connexion()->prepare(
            "SELECT 1 FROM utilisateurs WHERE id = :id AND role = 'CLIENT' AND est_actif = 1 LIMIT 1",
        );
        $statement->execute([':id' => $idClient]);
        return $statement->fetchColumn() !== false;
    }

    public static function validerApi(array $donnees, bool $creation = false): array
    {
        $erreurs = (new self())->valider($donnees);
        $idClient = $donnees['id_client'] ?? null;
        if (($creation && $idClient === null) || ($idClient !== null &&
            (!is_scalar($idClient) || filter_var($idClient, FILTER_VALIDATE_INT) === false || (int) $idClient < 1))) {
            $erreurs['id_client'] = 'identifiant client positif attendu';
        }
        if (array_key_exists('etat', $donnees)) {
            $erreurs['etat'] = 'utilisez la route de changement d’état dédiée';
        }
        return $erreurs;
    }

    /** CRUD réservé aux contrôleurs API versionnés. */
    public function creerPourApi(array $donnees, int $acteurId): int
    {
        $db = $this->connexion();
        $idClient = (int) $donnees['id_client'];
        if (!$this->clientExiste($idClient)) {
            throw new \InvalidArgumentException('Le client indiqué est introuvable ou inactif.');
        }
        do {
            $code = 'LIV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $check = $db->prepare('SELECT 1 FROM ' . self::TABLE . ' WHERE code_suivi = ? LIMIT 1');
            $check->execute([$code]);
        } while ($check->fetchColumn() !== false);
        $db->beginTransaction();
        try {
            $statement = $db->prepare(
                'INSERT INTO ' . self::TABLE . ' (code_suivi, id_client, adresse_collecte, adresse_destination,
                 nom_destinataire, telephone_destinataire, description_colis, poids, date_souhaitee, commentaire, etat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'EN_ATTENTE\')',
            );
            $statement->execute([$code, $idClient, trim((string) $donnees['adresse_collecte']),
                trim((string) $donnees['adresse_destination']), trim((string) $donnees['nom_destinataire']),
                trim((string) $donnees['telephone_destinataire']), trim((string) $donnees['description_colis']),
                ($donnees['poids'] ?? '') === '' ? null : (float) $donnees['poids'],
                ($donnees['date_souhaitee'] ?? '') === '' ? null : $donnees['date_souhaitee'],
                trim((string) ($donnees['commentaire'] ?? '')) ?: null]);
            $id = (int) $db->lastInsertId();
            $history = $db->prepare(
                'INSERT INTO historique_etats_livraison (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire) VALUES (?, NULL, \'EN_ATTENTE\', ?, ?)',
            );
            $history->execute([$id, $acteurId, 'Demande créée via API.']);
            $db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function modifierPourApi(int $id, array $donnees): bool
    {
        $db = $this->connexion();
        $statement = $db->prepare(
            'UPDATE ' . self::TABLE . ' SET id_client = ?, adresse_collecte = ?, adresse_destination = ?,
             nom_destinataire = ?, telephone_destinataire = ?, description_colis = ?, poids = ?, date_souhaitee = ?,
             commentaire = ?, date_modification = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
        );
        $statement->execute([(int) $donnees['id_client'], trim((string) $donnees['adresse_collecte']),
            trim((string) $donnees['adresse_destination']), trim((string) $donnees['nom_destinataire']),
            trim((string) $donnees['telephone_destinataire']), trim((string) $donnees['description_colis']),
            ($donnees['poids'] ?? '') === '' ? null : (float) $donnees['poids'],
            ($donnees['date_souhaitee'] ?? '') === '' ? null : $donnees['date_souhaitee'],
            trim((string) ($donnees['commentaire'] ?? '')) ?: null, $id]);
        return $statement->rowCount() > 0;
    }

    public function supprimerPourApi(int $id): bool
    {
        $statement = $this->connexion()->prepare(
            'UPDATE ' . self::TABLE . ' SET deleted_at = CURRENT_TIMESTAMP, date_modification = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
        );
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function valider(array $donnees): array
    {
        $erreurs = [];
        foreach (self::LONGUEURS as $champ => $maximum) {
            $valeur = $donnees[$champ] ?? '';
            if (!is_string($valeur)) {
                $erreurs[$champ] = 'texte attendu';
                continue;
            }
            $texte = trim($valeur);
            if ($texte === '' && $champ !== 'commentaire') {
                $erreurs[$champ] = 'obligatoire';
            } elseif (mb_strlen($texte) > $maximum) {
                $erreurs[$champ] = "maximum $maximum caractères";
            } elseif ($champ === 'telephone_destinataire' && !preg_match('/^[0-9+(). -]{7,30}$/D', $texte)) {
                $erreurs[$champ] = 'numéro invalide';
            }
        }

        $poids = $donnees['poids'] ?? '';
        if (!(is_string($poids) && trim($poids) === '') &&
            (!is_numeric($poids) || !is_finite((float) $poids) || (float) $poids <= 0)) {
            $erreurs['poids'] = 'nombre positif attendu';
        }

        $date = $donnees['date_souhaitee'] ?? '';
        if (is_string($date)) {
            $date = trim($date);
        }
        if ($date !== '') {
            $calendrier = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date)
                : false;
            if ($calendrier === false || $calendrier->format('Y-m-d') !== $date) {
                $erreurs['date_souhaitee'] = 'date valide au format AAAA-MM-JJ attendue';
            }
        }

        if (array_key_exists('etat', $donnees) && $donnees['etat'] !== 'EN_ATTENTE') {
            $erreurs['etat'] = 'seul EN_ATTENTE est autorisé pour cette opération';
        }

        return $erreurs;
    }

    /** Normalise une demande ayant passé la validation. */
    public function normaliserDonnees(array $donnees): array
    {
        $resultat = [];
        foreach (array_keys(self::LONGUEURS) as $champ) {
            $texte = trim($donnees[$champ] ?? '');
            $resultat[$champ] = $texte === '' ? null : $texte;
        }
        $date = trim($donnees['date_souhaitee'] ?? '');
        $poids = trim((string) ($donnees['poids'] ?? ''));
        $resultat['date_souhaitee'] = $date === '' ? null : $date;
        $resultat['poids'] = $poids === '' ? null : (float) $poids;
        return $resultat;
    }

    public function trouver(PDO $db, int $id, int $userId): ?array
    {
        $statement = $db->prepare(
            'SELECT d.*, u.nom AS client_name
             FROM demandes_livraison d
             JOIN utilisateurs u ON u.id = d.id_client
             WHERE d.deleted_at IS NULL AND d.id = ? AND d.id_client = ? LIMIT 1',
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function listerPourClient(PDO $db, int $idClient): array
    {
        $statement = $db->prepare(
            'SELECT id, code_suivi, etat, date_creation
             FROM demandes_livraison
             WHERE id_client = ? AND deleted_at IS NULL
             ORDER BY id ASC'
        );
        $statement->execute([$idClient]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lister(
        PDO $db,
        int $userId,
        string $search,
        string $status,
        OptionsListe $options,
        int $page
    ): array {
        $sql = 'SELECT d.*, u.nom AS client_name
            FROM demandes_livraison d
            JOIN utilisateurs u ON u.id = d.id_client
            WHERE d.deleted_at IS NULL AND d.id_client = ?';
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
        $countSql = 'SELECT COUNT(*) FROM demandes_livraison d WHERE d.deleted_at IS NULL AND d.id_client = ?';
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
        $options->filtrerAlertes($sql);
        $options->filtrerAlertes($countSql);
        $countStatement = $db->prepare($countSql);
        $countStatement->execute($countParams);
        $totalRows = (int) $countStatement->fetchColumn();

        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql .= $options->ordreSql() . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $statement = $db->prepare($sql);
        $statement->execute($params);

        return [
            'livraisons' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRows' => $totalRows,
            'perPage' => $perPage,
        ];
    }

    public function trouverLivreurActif(PDO $db, int $id): ?array
    {
        $statement = $db->prepare(
            'SELECT u.nom
             FROM affectations_livraison a
             JOIN utilisateurs u ON u.id = a.id_livreur
             WHERE a.id_demande_livraison = ? AND a.est_active = 1 LIMIT 1',
        );
        $statement->execute([$id]);
        $livreur = $statement->fetch();
        return $livreur === false ? null : $livreur;
    }

    public function listerHistorique(PDO $db, int $id): array
    {
        $historique = $db->prepare(
            'SELECT nouvel_etat, date_changement, commentaire
             FROM historique_etats_livraison
             WHERE id_demande_livraison = ?
             ORDER BY date_changement ASC, id ASC',
        );
        $historique->execute([$id]);
        return $historique->fetchAll(PDO::FETCH_ASSOC);
    }

    public function creer(PDO $db, int $userId, array $donnees): int
    {
        do {
            $code = 'LIV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $check = $db->prepare('SELECT id FROM demandes_livraison WHERE code_suivi = ? LIMIT 1');
            $check->execute([$code]);
        } while ($check->fetch() !== false);

        $statement = $db->prepare(
            'INSERT INTO demandes_livraison
             (code_suivi, id_client, adresse_collecte, adresse_destination,
              nom_destinataire, telephone_destinataire, description_colis,
              poids, date_souhaitee, commentaire, etat)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $statement->execute([
            $code,
            $userId,
            $donnees['adresse_collecte'],
            $donnees['adresse_destination'],
            $donnees['nom_destinataire'],
            $donnees['telephone_destinataire'],
            $donnees['description_colis'],
            $donnees['poids'],
            $donnees['date_souhaitee'],
            $donnees['commentaire'],
            'EN_ATTENTE',
        ]);

        $demandeId = (int) $db->lastInsertId();
        $historique = $db->prepare(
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
        return $demandeId;
    }

    /**
     * Annule une demande client encore en attente. L'appelant g?re la transaction.
     */
    public function modifier(PDO $db, int $id, int $userId): bool
    {
        $update = $db->prepare(
            'UPDATE demandes_livraison
             SET etat = ?, date_modification = CURRENT_TIMESTAMP
             WHERE deleted_at IS NULL AND id = ? AND id_client = ? AND etat = ?',
        );
        $update->execute(['ANNULEE', $id, $userId, 'EN_ATTENTE']);

        if ($update->rowCount() !== 1) {
            return false;
        }
        $historique = $db->prepare(
            'INSERT INTO historique_etats_livraison
             (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
             VALUES (?, ?, ?, ?, ?)',
        );
        $historique->execute([
            $id,
            'EN_ATTENTE',
            'ANNULEE',
            $userId,
            'Demande annulée par le client.',
        ]);
        return true;
    }

    public function modifierCoordonnees(PDO $db, int $id, int $idClient, array $donnees): bool
    {
        $statement = $db->prepare(
            "UPDATE demandes_livraison
             SET adresse_collecte = ?, adresse_destination = ?, nom_destinataire = ?,
                 telephone_destinataire = ?, description_colis = ?, poids = ?,
                 date_souhaitee = ?, commentaire = ?, date_modification = CURRENT_TIMESTAMP
             WHERE id = ? AND id_client = ? AND deleted_at IS NULL AND etat = 'EN_ATTENTE'",
        );
        $statement->execute([
            $donnees['adresse_collecte'],
            $donnees['adresse_destination'],
            $donnees['nom_destinataire'],
            $donnees['telephone_destinataire'],
            $donnees['description_colis'],
            $donnees['poids'],
            $donnees['date_souhaitee'],
            $donnees['commentaire'],
            $id,
            $idClient,
        ]);
        return $statement->rowCount() === 1;
    }

    public function supprimer(PDO $db, int $id, array $acteur): void
    {
        (new Corbeille())->agir($db, $id, $acteur, 'mise_corbeille');
    }

    public function trouverPreuve(PDO $db, int $id): ?array
    {
        $statement = $db->prepare(
            'SELECT nom_personne_reception, motif_echec, date_livraison
             FROM resultats_livraison WHERE id_demande_livraison = ?',
        );
        $statement->execute([$id]);
        $preuve = $statement->fetch(PDO::FETCH_ASSOC);
        return $preuve === false ? null : $preuve;
    }

    public function listerPourGestion(PDO $db, string $type, string $search, string $status, OptionsListe $options, int $page): array
    {
        $from = ' FROM demandes_livraison d
            LEFT JOIN affectations_livraison a ON a.id_demande_livraison = d.id AND a.est_active = 1
            LEFT JOIN utilisateurs u ON u.id = a.id_livreur WHERE d.deleted_at IS NULL';
        if ($type === 'attente') {
            $from .= " AND d.etat = 'EN_ATTENTE'";
        } elseif ($type === 'en_cours') {
            $from .= " AND d.etat IN ('ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')";
        } elseif ($type === 'historique') {
            $from .= " AND d.etat IN ('LIVREE', 'ECHEC')";
        }

        $params = [];
        if ($search !== '') {
            $from .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $terme = '%' . $search . '%';
            array_push($params, $terme, $terme, $terme);
        }
        if ($status !== '') {
            $from .= ' AND d.etat = ?';
            $params[] = $status;
        }

        $options->filtrerDates($from, $params);
        $options->filtrerAlertes($from);
        // Compter avant de limiter les résultats pour calculer la pagination.
        $count = $db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($totalPages, max(1, $page));
        $offset = ($page - 1) * $perPage;

        $sql =
            'SELECT d.id, d.code_suivi AS tracking_code,
            d.nom_destinataire AS recipient_name, d.adresse_destination AS destination_address,
            d.etat AS status, d.date_creation AS created_at, u.nom AS courier_name' .
            $from .
            $options->ordreSql() .
            ' LIMIT ' .
            $perPage .
            ' OFFSET ' .
            $offset;
        $statement = $db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return compact('rows', 'page', 'perPage', 'totalRows', 'totalPages');
    }

    public function trouverPourGestion(PDO $db, int $id): ?array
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
        WHERE d.deleted_at IS NULL AND d.id = ?
    ';

        $statement = $db->prepare($sql);
        $statement->execute([$id]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function trouverPourAffectation(PDO $db, int $id): ?array
    {
        $statement = $db->prepare(
            'SELECT
            id,
            code_suivi AS tracking_code,
            adresse_collecte AS pickup_address,
            adresse_destination AS destination_address,
            etat AS status
            FROM demandes_livraison
            WHERE deleted_at IS NULL AND id = ? ',
        );
        $statement->execute([$id]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function affecter(PDO $db, int $id, int $idLivreur, int $idGestionnaire): void
    {
        // Vérifier que le livreur existe et que son compte est actif.
        $livreur = $db->prepare(
            "SELECT id FROM utilisateurs
         WHERE id = ? AND role = 'LIVREUR' AND est_actif = 1",
        );
        $livreur->execute([$idLivreur]);

        if ($livreur->fetch() === false) {
            throw new \RuntimeException('Livreur indisponible.');
        }

        // Changer uniquement une demande encore acceptée.
        $demande = $db->prepare(
            "UPDATE demandes_livraison
         SET etat = 'AFFECTEE', date_modification = CURRENT_TIMESTAMP
         WHERE deleted_at IS NULL AND id = ? AND etat = 'ACCEPTEE'",
        );
        $demande->execute([$id]);

        if ($demande->rowCount() !== 1) {
            throw new \RuntimeException('La demande ne peut pas être affectée.');
        }

        $affectation = $db->prepare(
            'INSERT INTO affectations_livraison
            (id_demande_livraison, id_livreur, id_gestionnaire, est_active)
         VALUES (?, ?, ?, 1)',
        );
        $affectation->execute([$id, $idLivreur, $idGestionnaire]);

        $historique = $db->prepare(
            'INSERT INTO historique_etats_livraison
            (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
         VALUES (?, ?, ?, ?, ?)',
        );
        $historique->execute([
            $id,
            'ACCEPTEE',
            'AFFECTEE',
            $idGestionnaire,
            'Livreur affecté à la demande.',
        ]);
    }

    public function listerMissions(PDO $db, int $idLivreur, bool $historique, string $search, string $status, OptionsListe $options, int $page): array
    {
        $sql = 'SELECT d.id, d.code_suivi AS tracking_code,
                       d.nom_destinataire AS recipient_name,
                       d.adresse_destination AS destination_address,
                       d.etat AS status, d.date_creation AS created_at,
                       u.nom AS courier_name
                FROM affectations_livraison a
                JOIN demandes_livraison d ON d.id = a.id_demande_livraison
                JOIN utilisateurs u ON u.id = a.id_livreur
                WHERE d.deleted_at IS NULL AND a.id_livreur = ? AND a.est_active = 1';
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
        $options->filtrerAlertes($sql);
        $count = $db->prepare('SELECT COUNT(*) FROM (' . $sql . ') missions');
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($totalPages, max(1, $page));
        $offset = ($page - 1) * $perPage;
        $sql .= $options->ordreSql() . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

        $statement = $db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return compact('rows', 'page', 'perPage', 'totalRows', 'totalPages');
    }

    public function trouverDetailMission(PDO $db, int $id, int $idLivreur): ?array
    {
        // La demande et l'affectation doivent appartenir au livreur connecté.
        $statement = $db->prepare(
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
             WHERE d.deleted_at IS NULL AND d.id = ? AND a.id_livreur = ? AND a.est_active = 1
             LIMIT 1',
        );
        $statement->execute([$id, $idLivreur]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function trouverMissionAffectee(PDO $db, int $id, int $idLivreur): ?array
    {
        $statement = $db->prepare(
            'SELECT d.id, d.code_suivi AS tracking_code, d.etat AS status
             FROM demandes_livraison d
             JOIN affectations_livraison a ON a.id_demande_livraison = d.id
             WHERE d.deleted_at IS NULL AND d.id = ? AND a.id_livreur = ? AND a.est_active = 1',
        );
        $statement->execute([$id, $idLivreur]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function enregistrerAvancement(PDO $db, int $id, int $idLivreur, string $ancienEtat, string $status, string $note, string $received, string $reason, ?\DateTimeImmutable $date): void
    {
        $update = $db->prepare(
            'UPDATE demandes_livraison SET etat = ?, date_modification = CURRENT_TIMESTAMP
                 WHERE deleted_at IS NULL AND id = ? AND etat = ? AND EXISTS
                 (SELECT 1 FROM affectations_livraison WHERE id_demande_livraison = ? AND id_livreur = ? AND est_active = 1)',
        );
        $update->execute([$status, $id, $ancienEtat, $id, $idLivreur]);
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
            $ancienEtat,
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
    }

    public function listerCorbeille(PDO $db, ?int $idClient, int $page): array
    {
        $where = ' WHERE deleted_at IS NOT NULL';
        $params = [];
        if ($idClient !== null) {
            $where .= ' AND id_client = ?';
            $params[] = $idClient;
        }
        $count = $db->prepare('SELECT COUNT(*) FROM demandes_livraison' . $where);
        $count->execute($params);
        $pages = max(1, (int) ceil((int) $count->fetchColumn() / 20));
        $page = min($pages, max(1, $page));
        $lecture = $db->prepare('SELECT id, code_suivi, deleted_at FROM demandes_livraison' . $where
            . ' ORDER BY deleted_at DESC, id DESC LIMIT 20 OFFSET ' . (($page - 1) * 20));
        $lecture->execute($params);
        $elements = $lecture->fetchAll(PDO::FETCH_ASSOC);
        return compact('elements', 'page', 'pages');
    }
}
