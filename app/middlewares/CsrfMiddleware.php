<?php

namespace app\middlewares;

use app\controllers\ControleurErreur;
use flight\Engine;

class CsrfMiddleware
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
		$method = strtoupper((string) $this->app->request()->method);
		if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }
        $data = $this->app->request()->data;
		$jeton = $data->csrf_token;
		if (!is_string($jeton) || $jeton === '') {
			$jeton = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
		}
        if (
			$jeton === '' ||
			!hash_equals($_SESSION['csrf_token'], $jeton)
        ) {
			$chemin = parse_url($this->app->request()->url, PHP_URL_PATH) ?: '';
			if (strpos($chemin, '/api/v1/') === 0) {
				$this->app->json(['erreur' => 'Jeton CSRF invalide'], 403);
			} elseif (strpos($chemin, '/api/v2/') === 0) {
				$this->app->json([
					'erreur' => [
						'code' => 'CSRF_INVALIDE',
						'message' => 'Jeton CSRF invalide.',
						'champs' => (object) [],
					],
				], 403);
			} else {
				(new ControleurErreur($this->app))->accesInterdit();
			}
            $this->app->stop();
            exit();
        }
        // Tous les formulaires actuels attendent uniquement des champs simples.
        foreach ($data->getData() as $value) {
            if (is_array($value)) {
                (new ControleurErreur($this->app))->accesInterdit();
                $this->app->stop();
                exit();
            }
        }
		if ($method === 'POST') {
			\app\services\Formulaire::verifier($this->app);
		}
    }
}
