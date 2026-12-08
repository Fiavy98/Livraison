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
        if ($this->app->request()->method !== 'POST') {
            return;
        }
        $data = $this->app->request()->data;
        if (
            !is_string($data->csrf_token) ||
            !hash_equals($_SESSION['csrf_token'], $data->csrf_token)
        ) {
            (new ControleurErreur($this->app))->accesInterdit();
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
        \app\services\Formulaire::verifier($this->app);
    }
}
