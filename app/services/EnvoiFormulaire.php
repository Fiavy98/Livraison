<?php

namespace app\services;

use DomainException;
use PDO;

class EnvoiFormulaire
{
    /** Réserver dans la transaction qui crée aussi la demande et son historique. */
    public static function reserver(PDO $db, int $id, string $cle, array $champs): bool
    {
        $empreinte = hash('sha256', serialize($champs));
        $insertion = $db->prepare('INSERT OR IGNORE INTO envois_formulaire
            (id_utilisateur, cle, empreinte) VALUES (?, ?, ?)');
        $insertion->execute([$id, $cle, $empreinte]);
        if ($insertion->rowCount() === 1) {
            return true;
        }
        $lecture = $db->prepare('SELECT empreinte FROM envois_formulaire WHERE id_utilisateur = ? AND cle = ?');
        $lecture->execute([$id, $cle]);
        if (!hash_equals((string) $lecture->fetchColumn(), $empreinte)) {
            throw new DomainException('Cet envoi a déjà été enregistré avec d’autres données. Consultez vos livraisons ou ouvrez une nouvelle demande.', 409);
        }
        return false;
    }
}
