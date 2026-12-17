<?php

namespace app\controllers;

use app\models\DemandeLivraison;
use app\services\OptionsListe;

class ControleurLivreur extends ControleurBase
{
    public function tableauDeBord(): void
    {
        $this->afficherTableauDeBord('courier');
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

        $page = is_scalar($query->page) ? (int) $query->page : 1;
        $resultat = (new DemandeLivraison())->listerMissions($this->app->db(), $idLivreur, $historique, $search, $status, $options, $page);
        ['rows' => $rows, 'page' => $page, 'perPage' => $perPage, 'totalRows' => $totalRows, 'totalPages' => $totalPages] = $resultat;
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

        $modele = new DemandeLivraison();
        $row = $modele->trouverDetailMission($this->app->db(), (int) $id, $idLivreur);

        if ($row === null) {
            $this->error(404);
            return;
        }

        $row['history'] = $modele->listerHistorique($this->app->db(), (int) $id);
        $row['history'] = array_map(static function (array $event): array {
            return ['status' => $event['nouvel_etat'], 'date' => $event['date_changement'], 'note' => $event['commentaire']];
        }, $row['history']);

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
        return (new DemandeLivraison())->trouverMissionAffectee($this->app->db(), $id, $idLivreur);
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
            (new DemandeLivraison())->enregistrerAvancement(
                $db, $id, $idLivreur, $row['status'], $status, $note, $received, $reason, $validDate ? $date : null
            );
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
