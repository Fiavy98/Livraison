<?php
namespace app\controllers;

use flight\Engine;

/** Écrans de préparation : aucune authentification ni écriture en base. */
class ScreenController
{
    protected Engine $app;
    private array $statuses = [
        'EN_ATTENTE' => 'En attente',
        'ACCEPTEE' => 'Acceptée',
        'REFUSEE' => 'Refusée',
        'ANNULEE' => 'Annulée',
        'AFFECTEE' => 'Affectée',
        'RECUPEREE' => 'Récupérée',
        'EN_TRANSIT' => 'En transit',
        'LIVREE' => 'Livrée',
        'ECHEC' => 'Échec de livraison',
    ];

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    private function data(): array
    {
        return require __DIR__ . '/../data/preview.php';
    }

    private function rows(string $role, bool $operational = false): array
    {
        return array_values(
            array_filter($this->data(), function ($row) use ($role, $operational) {
                if ($role === 'client' && $row['client_id'] !== 1) {
                    return false;
                }
                if ($role === 'courier' && $row['courier_id'] !== 3) {
                    return false;
                }
                return !$operational ||
                    in_array(
                        $row['status'],
                        ['ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT'],
                        true,
                    );
            }),
        );
    }

    protected function render(
        string $view,
        string $title,
        string $role = 'public',
        array $data = []
    ): void {
        $idCompte = (int) ($_SESSION['utilisateur']['id'] ?? 0);
        $preferences = $idCompte > 0
            ? \app\services\Preferences::lire($this->app->db(), $idCompte)
            : ['langue' => 'fr', 'notifications' => 1];
        $textes = $preferences['langue'] === 'en' ? require __DIR__ . '/../lang/en.php' : [];
        $data['langue'] = $preferences['langue'];
        $data['notificationsActives'] = (int) $preferences['notifications'] === 1;
        $data['t'] = static function (string $texte) use ($textes): string {
            return $textes[$texte] ?? $texte;
        };
        $memoire = \app\services\Formulaire::lire(
            (string) parse_url($this->app->request()->url, PHP_URL_PATH),
        );
        $echapper = static function ($valeur): string {
            return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
        };
        $data['ancien'] = static function (string $champ, $defaut = '') use ($memoire) {
            return $memoire['valeurs'][$champ] ?? $defaut;
        };
        $data['champErreur'] = static function (string $champ, string $aide = '') use (
            $memoire,
            $echapper
        ): string {
            $erreur = isset($memoire['erreurs'][$champ]);
            $ids = trim($aide . ($erreur ? ' erreur-' . $champ : ''));
            return ($erreur ? 'aria-invalid="true" ' : '') .
                ($ids !== '' ? 'aria-describedby="' . $echapper($ids) . '"' : '');
        };
        $data['erreurChamp'] = static function (string $champ) use ($memoire, $echapper): string {
            return isset($memoire['erreurs'][$champ])
                ? '<p class="notice failure" role="alert" id="erreur-' .
                        $echapper($champ) .
                        '">' .
                        $echapper($memoire['erreurs'][$champ]) .
                        '</p>'
                : '';
        };
        if (
            in_array(
                $view,
                ['client/detail_livraison', 'gestion/detail_demande', 'livreur/detail_mission'],
                true,
            )
        ) {
            $statement = $this->app
                ->db()
                ->prepare(
                    'SELECT nom_personne_reception, motif_echec, date_livraison FROM resultats_livraison WHERE id_demande_livraison = ?',
                );
            $statement->execute([(int) $data['row']['id']]);
            $data['preuve'] = $statement->fetch(\PDO::FETCH_ASSOC);
        }
        $data += [
            'title' => $title,
            'role' => $role,
            'statuses' => array_map($data['t'], $this->statuses),
            'currentPath' => parse_url($this->app->request()->url, PHP_URL_PATH),
            'e' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            },
            'url' => function (string $path): string {
                return rtrim((string) $this->app->get('flight.base_url'), '/') . $path;
            },
        ];
        $this->app->render($view, $data, 'pageContent');
        // Conserver le HTML dans la réponse pour envoyer le statut avant le contenu,
        // y compris lorsque la page est rendue hors d'une route (erreur 404).
        $this->app->response()->write($this->app->view()->fetch('layouts/main', $data));
    }

    public function home(): void
    {
        $this->render('public/accueil', 'Vos colis, en toute simplicité');
    }
    public function auth(string $mode): void
    {
        $this->render(
            'authentification/' . ($mode === 'login' ? 'connexion' : 'inscription'),
            $mode === 'login' ? 'Bon retour parmi nous' : 'Créez votre compte',
        );
    }
    public function profile(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $utilisateur = null;

        if (is_array($sessionUser) && (int) ($sessionUser['id'] ?? 0) > 0) {
            $statement = $this->app->db()->prepare(
                'SELECT id, nom, courriel, telephone, role, est_actif
                 FROM utilisateurs WHERE id = ? LIMIT 1',
            );
            $statement->execute([(int) $sessionUser['id']]);
            $utilisateur = $statement->fetch();

            if ($utilisateur !== false) {
                $_SESSION['utilisateur'] = array_replace($sessionUser, $utilisateur);
            }
        }

        $this->render('client/profil', 'Mon profil', 'client', compact('utilisateur'));
    }

    public function profileEdit(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $utilisateur = null;

        if (is_array($sessionUser) && (int) ($sessionUser['id'] ?? 0) > 0) {
            $statement = $this->app->db()->prepare(
                'SELECT id, nom, courriel, telephone, role, est_actif
                 FROM utilisateurs WHERE id = ? LIMIT 1',
            );
            $statement->execute([(int) $sessionUser['id']]);
            $utilisateur = $statement->fetch();
        }

        $this->render(
            'client/modifier_profil',
            'Modifier mon profil',
            'client',
            compact('utilisateur'),
        );
    }

    public function profilePasswordEdit(): void
    {
        $this->render('client/modifier_mot_de_passe', 'Modifier mon mot de passe', 'client');
    }

    public function newDelivery(): void
    {
        $this->render('client/nouvelle_livraison', 'Nouvelle demande de livraison', 'client');
    }

    public function dashboard(string $role): void
    {
        $rows = $this->rows($role);
        $views = [
            'client' => 'client/tableau_de_bord',
            'management' => 'gestion/tableau_de_bord',
            'courier' => 'livreur/tableau_de_bord',
        ];
        $this->render($views[$role], 'Tableau de bord', $role, compact('rows'));
    }

    public function deliveries(string $role, bool $operational = false): void
    {
        $query = $this->app->request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? $query->statut : '';
        $rows = array_values(
            array_filter($this->rows($role, $operational), function ($row) use ($search, $status) {
                return ($status === '' || $row['status'] === $status) &&
                    ($search === '' ||
                        stripos(
                            $row['tracking_code'] .
                                ' ' .
                                $row['recipient_name'] .
                                ' ' .
                                $row['destination_address'],
                            $search,
                        ) !== false);
            }),
        );
        $totalRows = count($rows);
        $perPage = 10;
        $page = max(1, (int) ($query->page ?? 1));
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $rows = array_slice($rows, ($page - 1) * $perPage, $perPage);
        $titles = [
            'client' => 'Mes livraisons',
            'management' => 'Demandes à traiter',
            'courier' => 'Mes missions',
        ];
        $this->render(
            [
                'client' => 'client/liste_livraisons',
                'management' => 'gestion/liste_demandes',
                'courier' => 'livreur/liste_missions',
            ][$role],
            $operational ? 'Livraisons opérationnelles' : $titles[$role],
            $role,
            compact(
                'rows',
                'search',
                'status',
                'operational',
                'page',
                'totalPages',
                'totalRows',
                'perPage',
            ),
        );
    }

    private function find(string $role, $id): ?array
    {
        foreach ($this->rows($role) as $row) {
            if ((string) $row['id'] === (string) $id) {
                return $row;
            }
        }
        $this->error(404);
        return null;
    }

    public function detail(string $role, $id): void
    {
        $row = $this->find($role, $id);
        if ($row === null) {
            return;
        }
        $views = [
            'client' => 'client/detail_livraison',
            'management' => 'gestion/detail_demande',
            'courier' => 'livreur/detail_mission',
        ];
        $this->render($views[$role], 'Détail ' . $row['tracking_code'], $role, compact('row'));
    }

    public function assignment($id): void
    {
        $row = $this->find('management', $id);
        if ($row === null) {
            return;
        }
        $this->render(
            'gestion/affectation_livreur',
            'Affecter un livreur',
            'management',
            compact('row'),
        );
    }

    public function updateMission($id): void
    {
        $row = $this->find('courier', $id);
        if ($row === null) {
            return;
        }
        $transitions = [
            'AFFECTEE' => ['RECUPEREE'],
            'RECUPEREE' => ['EN_TRANSIT'],
            'EN_TRANSIT' => ['LIVREE', 'ECHEC'],
        ];
        $nextStatuses = $transitions[$row['status']] ?? [];
        $this->render(
            'livreur/mise_a_jour_mission',
            'Mettre à jour la mission',
            'courier',
            compact('row', 'nextStatuses'),
        );
    }

    public function couriers(): void
    {
        $this->render('gestion/liste_livreurs', 'Équipe de livreurs', 'management');
    }
    public function components(): void
    {
        $this->render('shared/components', 'États et messages');
    }

    public function error(int $code): void
    {
        $titles = [
            403 => 'Accès interdit',
            404 => 'Page introuvable',
            500 => 'Une erreur est survenue',
        ];
        $this->app->response()->status($code);
        $this->render('erreurs/erreur', $titles[$code], 'public', compact('code'));
    }
}
