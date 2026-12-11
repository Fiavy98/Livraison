<?php

namespace app\services;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;
use flight\util\Collection;

class TableauDeBord
{
    public function charger(PDO $db, Collection $query, string $role, int $id): array
    {
        if (
            !in_array($role, ['client', 'management', 'courier'], true) ||
            ($role !== 'management' && $id <= 0)
        ) {
            throw new InvalidArgumentException('Périmètre du tableau de bord invalide.');
        }
        $jour = new DateTimeImmutable('today');
        $aujourdhui = $jour->format('Y-m-d');
        $choixPeriodes = [
            'tout' => 'Toutes les dates',
            'jour' => 'Aujourd’hui',
            'semaine' => '7 derniers jours',
            'mois' => 'Ce mois',
            'personnalisee' => 'Période personnalisée',
        ];
        $periode =
            is_string($query->periode) && isset($choixPeriodes[$query->periode])
                ? $query->periode
                : ($query->debut || $query->fin
                    ? 'personnalisee'
                    : 'tout');
        $filtres = new Collection($query->getData());
        if ($periode !== 'personnalisee') {
            $filtres->debut =
                $periode === 'jour'
                    ? $aujourdhui
                    : ($periode === 'semaine'
                        ? $jour->modify('-6 days')->format('Y-m-d')
                        : ($periode === 'mois'
                            ? $jour->format('Y-m-01')
                            : ''));
            $filtres->fin = $periode === 'tout' ? '' : $aujourdhui;
        }
        $options = new OptionsListe($filtres, OptionsListe::LIVRAISONS);
        $search = is_string($query->q) ? trim($query->q) : '';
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
        $status =
            is_string($query->statut) && in_array($query->statut, $etats, true)
                ? $query->statut
                : '';
        $from = ' FROM demandes_livraison d
            LEFT JOIN affectations_livraison a ON a.id_demande_livraison = d.id AND a.est_active = 1
            LEFT JOIN utilisateurs u ON u.id = a.id_livreur WHERE d.deleted_at IS NULL';
        $params = [];
        if ($role === 'client') {
            $from .= ' AND d.id_client = ?';
            $params[] = $id;
        } elseif ($role === 'courier') {
            $from .= ' AND a.id_livreur = ?';
            $params[] = $id;
        }
        $options->filtrerDates($from, $params);
        $attente = $role === 'courier' ? "d.etat = 'AFFECTEE'" : "d.etat = 'EN_ATTENTE'";
        $actifs =
            $role === 'courier'
                ? "d.etat IN ('RECUPEREE', 'EN_TRANSIT')"
                : "d.etat IN ('ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')";
        $retard = "d.date_souhaitee < ? AND d.etat IN
            ('EN_ATTENTE', 'ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')";
        $select = 'SELECT d.id, d.code_suivi AS tracking_code,
            d.nom_destinataire AS recipient_name, d.adresse_destination AS destination_address,
            d.etat AS status, d.date_creation AS created_at, u.nom AS courier_name';

        // Une même lecture SQLite garde les compteurs et les listes cohérents.
        $db->beginTransaction();
        try {
            $compteurs = $db->prepare(
                "SELECT COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN $attente THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN $actifs THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN d.etat IN ('LIVREE', 'ECHEC') THEN 1 ELSE 0 END), 0) AS done,
                COALESCE(SUM(CASE WHEN d.etat = 'LIVREE' THEN 1 ELSE 0 END), 0) AS delivered,
                COALESCE(SUM(CASE WHEN d.etat = 'ECHEC' THEN 1 ELSE 0 END), 0) AS failed,
                COALESCE(SUM(CASE WHEN d.etat = 'EN_ATTENTE' AND d.date_creation < datetime('now', '-48 hours')
                    THEN 1 ELSE 0 END), 0) AS waiting_long,
                COALESCE(SUM(CASE WHEN $retard THEN 1 ELSE 0 END), 0) AS late,
                COALESCE(SUM(CASE WHEN substr(d.date_creation, 1, 10) = ? THEN 1 ELSE 0 END), 0) AS today,
                COALESCE(SUM(CASE WHEN d.etat = 'ACCEPTEE' AND a.id IS NULL THEN 1 ELSE 0 END), 0) AS unassigned" .
                    $from,
            );
            $compteurs->execute(array_merge([$aujourdhui, $aujourdhui], $params));
            $statistiques = array_map('intval', $compteurs->fetch(PDO::FETCH_ASSOC));

            $groupes = $db->prepare(
                'SELECT d.etat, COUNT(*) AS nombre' . $from . ' GROUP BY d.etat',
            );
            $groupes->execute($params);
            $repartition = array_fill_keys($etats, 0);
            foreach ($groupes->fetchAll(PDO::FETCH_ASSOC) as $groupe) {
                $repartition[$groupe['etat']] = (int) $groupe['nombre'];
            }

            $recentFrom = $from;
            $recentParams = $params;
            if ($search !== '') {
                $recentFrom .=
                    ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
                array_push(
                    $recentParams,
                    '%' . $search . '%',
                    '%' . $search . '%',
                    '%' . $search . '%',
                );
            }
            if ($status !== '') {
                $recentFrom .= ' AND d.etat = ?';
                $recentParams[] = $status;
            }
            $compter = $db->prepare('SELECT COUNT(*)' . $recentFrom);
            $compter->execute($recentParams);
            $totalRows = (int) $compter->fetchColumn();
            $recents = $db->prepare($select . $recentFrom . $options->ordreSql() . ' LIMIT 10');
            $recents->execute($recentParams);
            $rows = $recents->fetchAll(PDO::FETCH_ASSOC);

            $urgents = $db->prepare(
                $select .
                    ", d.date_souhaitee AS desired_date,
                CASE WHEN $retard THEN 1 ELSE 0 END AS retard,
                CASE WHEN d.etat = 'ACCEPTEE' AND a.id IS NULL THEN 1 ELSE 0 END AS a_affecter" .
                    $from .
                    " AND (($retard) OR (d.etat = 'ACCEPTEE' AND a.id IS NULL))
                ORDER BY retard DESC, d.date_souhaitee ASC, d.date_creation ASC, d.id ASC LIMIT 5",
            );
            $urgents->execute(array_merge([$aujourdhui], $params, [$aujourdhui]));
            $priorites = $urgents->fetchAll(PDO::FETCH_ASSOC);
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
        $tauxReussite =
            $statistiques['done'] > 0
                ? round((100 * $statistiques['delivered']) / $statistiques['done'], 1)
                : null;
        $listeBase = [
            'client' => '/client/livraisons',
            'management' => '/gestion/demandes',
            'courier' => '/livreur/missions',
        ][$role];
        $contexte = $options->vue($search, $status);
        $criteresPeriode = $options->vue('')['listeQuery'];
        $contexte['listeQuery']['periode'] = $periode;
        return compact(
            'periode',
            'choixPeriodes',
            'aujourdhui',
            'statistiques',
            'repartition',
            'rows',
            'priorites',
            'totalRows',
            'tauxReussite',
            'listeBase',
            'criteresPeriode',
            'search',
            'status',
        ) + $contexte;
    }
}
