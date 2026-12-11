<?php

namespace app\services;

use PDO;
use InvalidArgumentException;

class Preferences
{
    public static function lire(PDO $db, int $id): array
    {
        $lecture = $db->prepare('SELECT langue, notifications FROM preferences_utilisateur WHERE id_utilisateur = ?');
        $lecture->execute([$id]);
        return $lecture->fetch(PDO::FETCH_ASSOC) ?: ['langue' => 'fr', 'notifications' => 1];
    }

    public static function enregistrer(PDO $db, int $id, $langue, $notifications): void
    {
        if (!in_array($langue, ['fr', 'en'], true) || !in_array($notifications, ['0', '1'], true)) {
            throw new InvalidArgumentException('Choisissez une langue et une option de notification valides.');
        }
        $db->prepare('INSERT INTO preferences_utilisateur (id_utilisateur, langue, notifications)
            VALUES (?, ?, ?) ON CONFLICT(id_utilisateur) DO UPDATE SET
            langue = excluded.langue, notifications = excluded.notifications,
            date_modification = CURRENT_TIMESTAMP')->execute([$id, $langue, (int) $notifications]);
    }
}
