<?php

namespace app\services;

use PDO;
use RuntimeException;
use Throwable;

class Corbeille
{
    public function agir(PDO $db, int $id, array $acteur, string $action): void
    {
        $role = $acteur['role'] ?? '';
        if (!in_array($role, ['CLIENT', 'GESTIONNAIRE', 'ADMINISTRATEUR'], true)
            || !in_array($action, ['mise_corbeille', 'restauration', 'suppression_definitive'], true)
            || ($action === 'suppression_definitive' && $role !== 'ADMINISTRATEUR')) {
            throw new RuntimeException('Action interdite.', 403);
        }
        $db->beginTransaction();
        try {
            $lecture = $db->prepare('SELECT * FROM demandes_livraison WHERE id = ?');
            $lecture->execute([$id]);
            $demande = $lecture->fetch(PDO::FETCH_ASSOC);
            if (!$demande || ($role === 'CLIENT' && (int) $demande['id_client'] !== (int) $acteur['id'])) {
                throw new RuntimeException('Demande introuvable.', 404);
            }
            $supprimee = $demande['deleted_at'] !== null;
            if (($action === 'mise_corbeille') === $supprimee || $demande['etat'] !== 'EN_ATTENTE') {
                throw new RuntimeException('État incompatible avec cette action.', 409);
            }
            // Aucune mission ni preuve ne doit être effacée par la corbeille.
            $liens = $db->prepare('SELECT EXISTS(SELECT 1 FROM affectations_livraison WHERE id_demande_livraison = ?)
                OR EXISTS(SELECT 1 FROM resultats_livraison WHERE id_demande_livraison = ?)');
            $liens->execute([$id, $id]);
            if ($liens->fetchColumn()) {
                throw new RuntimeException('Une mission ou une preuve est liée à cette demande.', 409);
            }
            if ($action === 'restauration') {
                $client = $db->prepare("SELECT 1 FROM utilisateurs WHERE id = ? AND role = 'CLIENT' AND est_actif = 1");
                $client->execute([$demande['id_client']]);
                if (!$client->fetchColumn()) {
                    throw new RuntimeException('Le compte client doit être actif avant la restauration.', 409);
                }
            }
            $journal = $db->prepare('INSERT INTO journal_actions (id_utilisateur, action, id_demande, code_suivi)
                VALUES (?, ?, ?, ?)');
            $journal->execute([$acteur['id'], $action, $id, $demande['code_suivi']]);
            $audit = $db->prepare('INSERT INTO AuditLog (utilisateur_id, action, ressource, ressource_id)
                VALUES (?, ?, ?, ?)');
            $audit->execute([$acteur['id'], $action, 'demande_livraison', $id]);
            if ($action === 'suppression_definitive') {
                $db->prepare('DELETE FROM historique_etats_livraison WHERE id_demande_livraison = ?')->execute([$id]);
                $db->prepare('DELETE FROM demandes_livraison WHERE id = ? AND deleted_at IS NOT NULL')->execute([$id]);
            } else {
                $date = $action === 'mise_corbeille' ? gmdate('Y-m-d H:i:s') : null;
                $db->prepare('UPDATE demandes_livraison SET deleted_at = ?, date_modification = CURRENT_TIMESTAMP WHERE id = ?')
                    ->execute([$date, $id]);
            }
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }
}
