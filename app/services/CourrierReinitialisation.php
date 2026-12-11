<?php

namespace app\services;

use RuntimeException;

class CourrierReinitialisation
{
    /** Simulation locale : le lien reste dans une boîte serveur hors du dossier public. */
    public static function envoyer(string $email, string $lien): void
    {
        $dossier = getenv('LIVRAISON_MAIL_DIR') ?: __DIR__ . '/../log/mails';
        if (!is_dir($dossier) && !mkdir($dossier, 0700, true) && !is_dir($dossier)) {
            throw new RuntimeException('Boîte de simulation indisponible.');
        }
        $message = json_encode(['destinataire' => $email, 'lien' => $lien,
            'date' => gmdate('c')], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $fichier = $dossier . '/' . bin2hex(random_bytes(16)) . '.json';
        if (file_put_contents($fichier, $message, LOCK_EX) === false) {
            throw new RuntimeException('Envoi simulé impossible.');
        }
        chmod($fichier, 0600);
    }
}
