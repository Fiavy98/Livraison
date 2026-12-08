<?php

namespace app\services;

use DateTimeImmutable;
use flight\Engine;

class Formulaire
{
    private const VALEURS = [
        'name',
        'email',
        'phone',
        'role',
        'pickup_address',
        'destination_address',
        'recipient_name',
        'recipient_phone',
        'package_description',
        'weight',
        'desired_date',
        'comment',
        'courier_id',
        'status',
        'note',
        'received_by_name',
        'delivered_at',
        'failure_reason',
    ];

    private static function type(string $path): string
    {
        $types = [
            '/inscription' => 'inscription',
            '/connexion' => 'connexion',
            '/client/profil/modifier' => 'profil',
            '/client/mot-de-passe' => 'password',
            '/client/livraisons/nouvelle' => 'demande',
            '/admin/personnel' => 'personnel',
        ];
        if (isset($types[$path])) {
            return $types[$path];
        }
        if (preg_match('~^/gestion/demandes/[0-9]+/affecter$~', $path)) {
            return 'affectation';
        }
        return preg_match('~^/livreur/missions/[0-9]+/maj$~', $path) ? 'mission' : '';
    }

    public static function verifier(Engine $app): void
    {
        $path = (string) parse_url($app->request()->url, PHP_URL_PATH);
        $type = self::type($path);
        if ($type === '' || $type === 'connexion') {
            return;
        }
        $data = $app->request()->data;
        $erreurs = [];
        $texte = static function (string $champ, int $min, int $max) use ($data, &$erreurs): void {
            $longueur = mb_strlen(trim((string) $data->$champ));
            if ($longueur < $min || $longueur > $max) {
                $erreurs[$champ] =
                    $min > 0
                        ? 'Renseignez ce champ (' . $min . ' à ' . $max . ' caractères).'
                        : 'Maximum : ' . $max . ' caractères.';
            }
        };
        if (in_array($type, ['inscription', 'profil', 'personnel'], true)) {
            $texte('name', 2, 100);
            if (
                !filter_var(trim((string) $data->email), FILTER_VALIDATE_EMAIL) ||
                mb_strlen((string) $data->email) > 255
            ) {
                $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
            }
            if (!preg_match('/^[0-9+(). -]{7,30}$/', trim((string) $data->phone))) {
                $erreurs['phone'] = 'Saisissez un téléphone valide (7 à 30 caractères).';
            }
        }
        if (in_array($type, ['inscription', 'personnel', 'password'], true)) {
            $champ = $type === 'password' ? 'new_password' : 'password';
            $mot = (string) $data->$champ;
            if (mb_strlen($mot) < 8 || strlen($mot) > 72 || strpos($mot, "\0") !== false) {
                $erreurs[$champ] = 'Au moins 8 caractères, au plus 72 octets.';
            }
            if (
                $type !== 'personnel' &&
                ((string) $data->password_confirmation === '' ||
                    !hash_equals($mot, (string) $data->password_confirmation))
            ) {
                $erreurs['password_confirmation'] =
                    'Les deux mots de passe doivent être identiques.';
            }
        }
        if ($type === 'password' && (string) $data->current_password === '') {
            $erreurs['current_password'] = 'Saisissez votre mot de passe actuel.';
        }
        if ($type === 'personnel' && !in_array($data->role, ['LIVREUR', 'GESTIONNAIRE'], true)) {
            $erreurs['role'] = 'Choisissez un rôle proposé.';
        }
        if ($type === 'demande') {
            foreach (
                [
                    'pickup_address' => 500,
                    'destination_address' => 500,
                    'recipient_name' => 100,
                    'package_description' => 1000,
                ]
                as $champ => $max
            ) {
                $texte($champ, 1, $max);
            }
            $texte('comment', 0, 500);
            if (!preg_match('/^[0-9+(). -]{7,30}$/', trim((string) $data->recipient_phone))) {
                $erreurs['recipient_phone'] = 'Saisissez un téléphone valide.';
            }
            $poids = trim((string) $data->weight);
            if (
                $poids !== '' &&
                (!is_numeric($poids) ||
                    !is_finite((float) $poids) ||
                    (float) $poids < 0.01 ||
                    abs((float) $poids * 100 - round((float) $poids * 100)) > 0.000001)
            ) {
                $erreurs['weight'] = 'Poids minimum : 0,01 kg, avec deux décimales au maximum.';
            }
            if (
                $data->desired_date !== null &&
                $data->desired_date !== '' &&
                !self::date(trim((string) $data->desired_date), 'Y-m-d')
            ) {
                $erreurs['desired_date'] = 'Choisissez une date valide.';
            }
        }
        if (
            $type === 'affectation' &&
            (!ctype_digit((string) $data->courier_id) || (int) $data->courier_id <= 0)
        ) {
            $erreurs['courier_id'] = 'Choisissez un livreur disponible.';
        }
        if ($type === 'mission') {
            $texte('note', 0, 500);
            $texte('received_by_name', $data->status === 'LIVREE' ? 1 : 0, 100);
            $texte('failure_reason', $data->status === 'ECHEC' ? 1 : 0, 1000);
            if (
                $data->status === 'LIVREE' &&
                !self::date((string) $data->delivered_at, 'Y-m-d\TH:i')
            ) {
                $erreurs['delivered_at'] = 'Renseignez une date et une heure valides.';
            }
        }
        if ($erreurs === []) {
            return;
        }
        $code = 'validation';
        if ($type === 'inscription') {
            $codes = [
                'name' => 'nom',
                'email' => 'email',
                'phone' => 'telephone',
                'password' => 'motdepasse',
                'password_confirmation' => 'confirmation',
            ];
            $code = $codes[array_key_first($erreurs)] ?? 'champs';
        } elseif ($type === 'password') {
            $code = 'motdepasse';
        } elseif ($type === 'demande') {
            $code =
                count($erreurs) === 1 && isset($erreurs['weight'])
                    ? 'poids'
                    : (count($erreurs) === 1 && isset($erreurs['desired_date'])
                        ? 'date'
                        : 'champs');
        } elseif ($type === 'affectation') {
            $code = 'affectation';
        }
        $app->set('formulaire.erreurs', $erreurs);
        $app->redirect($path . '?erreur=' . $code);
        exit();
    }

    private static function date(string $valeur, string $format): bool
    {
        $pattern =
            $format === 'Y-m-d' ? '/^\d{4}-\d{2}-\d{2}$/D' : '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D';
        if (!preg_match($pattern, $valeur)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!' . $format, $valeur);
        return $date !== false && $date->format($format) === $valeur;
    }

    public static function memoriser(Engine $app, string $destination): void
    {
        if ($app->request()->method !== 'POST') {
            return;
        }
        $path = (string) parse_url($destination, PHP_URL_PATH);
        parse_str((string) parse_url($destination, PHP_URL_QUERY), $query);
        if (self::type($path) === '' || !isset($query['erreur'])) {
            return;
        }
        $valeurs = [];
        foreach (self::VALEURS as $champ) {
            $valeur = $app->request()->data->$champ;
            if (is_string($valeur)) {
                $valeurs[$champ] = mb_substr($valeur, 0, 2000);
            }
        }
        $erreurs = $app->get('formulaire.erreurs') ?? [];
        if ($erreurs === []) {
            $type = self::type($path);
            $champ = 'general';
            $message = 'Vérifiez les informations et réessayez.';
            if (in_array($query['erreur'], ['email_existe', 'creation'], true)) {
                $champ = 'email';
                $message = 'Cette adresse est déjà utilisée ou ne peut pas être enregistrée.';
            } elseif ($type === 'password') {
                $champ = 'current_password';
                $message = 'Le mot de passe actuel est incorrect.';
            } elseif ($type === 'connexion') {
                $champ = filter_var(
                    trim((string) $app->request()->data->email),
                    FILTER_VALIDATE_EMAIL,
                )
                    ? 'password'
                    : 'email';
                $message =
                    $query['erreur'] === 'verrouille'
                        ? 'Trop de tentatives. Patientez avant de réessayer.'
                        : 'Identifiants incorrects.';
            } elseif ($type === 'mission') {
                $champ = 'status';
                $message = 'Cet état ne peut pas être enregistré pour cette mission.';
            } elseif ($type === 'affectation') {
                $champ = 'courier_id';
                $message = 'Ce livreur ne peut pas être affecté à cette demande.';
            }
            $erreurs[$champ] = $message;
            if ($type === 'connexion' && (string) $app->request()->data->password === '') {
                $erreurs['password'] = 'Saisissez votre mot de passe.';
            }
        }
        $_SESSION['formulaires'][$path] = [
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'date' => time(),
        ];
        $_SESSION['formulaires'] = array_slice($_SESSION['formulaires'], -10, null, true);
    }

    public static function lire(string $path): array
    {
        $memoire = $_SESSION['formulaires'][$path] ?? [];
        unset($_SESSION['formulaires'][$path]);
        return ($memoire['date'] ?? 0) >= time() - 600 ? $memoire : [];
    }
}
