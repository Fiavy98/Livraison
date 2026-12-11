<?php

namespace app\services;

use PDO;
use Throwable;

class Migrations
{
    public static function appliquer(PDO $db): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS migrations (nom TEXT PRIMARY KEY)');
        foreach (glob(__DIR__ . '/../../sql/migrations/*.sql') as $fichier) {
            $nom = basename($fichier);
            $lecture = $db->prepare('SELECT 1 FROM migrations WHERE nom = ?');
            $lecture->execute([$nom]);
            if ($lecture->fetchColumn()) {
                continue;
            }
            $db->beginTransaction();
            try {
                // Revérifier après la prise du verrou pour les démarrages simultanés.
                $db->exec('UPDATE migrations SET nom = nom WHERE 0');
                $lecture->execute([$nom]);
                if (!$lecture->fetchColumn()) {
                    $db->exec(file_get_contents($fichier));
                    $db->prepare('INSERT INTO migrations (nom) VALUES (?)')->execute([$nom]);
                }
                $db->commit();
            } catch (Throwable $exception) {
                $db->rollBack();
                throw $exception;
            }
        }
    }
}
