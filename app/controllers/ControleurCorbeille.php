<?php

namespace app\controllers;

use app\services\Corbeille;
use PDO;
use Throwable;

class ControleurCorbeille extends ControleurBase
{
    private function autorise(): bool
    {
        if (!in_array($_SESSION['utilisateur']['role'], ['CLIENT', 'GESTIONNAIRE', 'ADMINISTRATEUR'], true)) {
            $this->error(403);
            return false;
        }
        return true;
    }

    public function liste(): void
    {
        if (!$this->autorise()) {
            return;
        }
        $acteur = $_SESSION['utilisateur'];
        $where = ' WHERE deleted_at IS NOT NULL';
        $params = [];
        if ($acteur['role'] === 'CLIENT') {
            $where .= ' AND id_client = ?';
            $params[] = $acteur['id'];
        }
        $db = $this->app->db();
        $count = $db->prepare('SELECT COUNT(*) FROM demandes_livraison' . $where);
        $count->execute($params);
        $pages = max(1, (int) ceil((int) $count->fetchColumn() / 20));
        $page = min($pages, max(1, (int) $this->app->request()->query->page));
        $lecture = $db->prepare('SELECT id, code_suivi, deleted_at FROM demandes_livraison' . $where
            . ' ORDER BY deleted_at DESC, id DESC LIMIT 20 OFFSET ' . (($page - 1) * 20));
        $lecture->execute($params);
        $elements = $lecture->fetchAll(PDO::FETCH_ASSOC);
        $administrateur = $acteur['role'] === 'ADMINISTRATEUR';
        $erreur = is_string($this->app->request()->query->erreur) ? $this->app->request()->query->erreur : '';
        $succes = $this->app->request()->query->succes === 'oui';
        $role = $acteur['role'] === 'CLIENT' ? 'client' : 'management';
        $this->render('corbeille/liste', 'Corbeille', $role, compact('elements', 'page', 'pages', 'administrateur', 'erreur', 'succes'));
    }

    public function restaurer($id): void
    {
        $this->agir((int) $id, 'restauration');
    }

    public function purger($id): void
    {
        if ($_SESSION['utilisateur']['role'] !== 'ADMINISTRATEUR') {
            $this->error(403);
            return;
        }
        if ($this->app->request()->data->confirmation !== 'oui') {
            $this->app->response()->status(422);
            $this->liste();
            return;
        }
        $this->agir((int) $id, 'suppression_definitive');
    }

    private function agir(int $id, string $action): void
    {
        if (!$this->autorise()) {
            return;
        }
        try {
            (new Corbeille())->agir($this->app->db(), $id, $_SESSION['utilisateur'], $action);
        } catch (Throwable $exception) {
            if (in_array($exception->getCode(), [403, 404], true)) {
                $this->error($exception->getCode());
                return;
            }
            $this->app->redirect('/corbeille?erreur=action');
            return;
        }
        $this->app->redirect('/corbeille?succes=oui');
    }

    public function journal(): void
    {
        $db = $this->app->db();
        $pages = max(1, (int) ceil((int) $db->query('SELECT COUNT(*) FROM journal_actions')->fetchColumn() / 25));
        $param = $this->app->request()->query->page;
        $page = min($pages, max(1, is_scalar($param) ? (int) $param : 1));
        $evenements = $db->query('SELECT j.*, u.nom FROM journal_actions j
            LEFT JOIN utilisateurs u ON u.id = j.id_utilisateur
            ORDER BY j.id DESC LIMIT 25 OFFSET ' . (($page - 1) * 25))->fetchAll(PDO::FETCH_ASSOC);
        $this->render('corbeille/journal', 'Journal de la corbeille', 'management', compact('evenements', 'page', 'pages'));
    }
}
