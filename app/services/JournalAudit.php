<?php

namespace app\services;

use flight\Engine;

final class JournalAudit
{
    /**
     * Enregistre uniquement des métadonnées d’action. Aucun mot de passe,
     * jeton, adresse e-mail saisie ou contenu de formulaire n’est accepté.
     */
    public static function enregistrer(
        Engine $app,
        string $action,
        string $ressource,
        ?int $ressourceId = null
    ): void {
        $utilisateur = $_SESSION['utilisateur'] ?? null;
        $utilisateurId = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
        $utilisateurId = $utilisateurId > 0 ? $utilisateurId : null;
        $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null;
        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 500) : null;

        $statement = $app->db()->prepare(
            'INSERT INTO AuditLog
             (utilisateur_id, action, ressource, ressource_id, adresse_ip, user_agent)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$utilisateurId, $action, $ressource, $ressourceId, $ip, $agent]);
    }
}
