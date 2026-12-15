<?php

namespace app\api;

use app\middlewares\ClientMiddleware;

class ClientApiMiddleware extends ClientMiddleware
{
    public function before(array $params): void
    {
        if ($this->app->request()->method !== ($_SERVER['REQUEST_METHOD'] ?? 'GET')) {
            $this->app->jsonHalt(['erreur' => 'Verbe HTTP invalide'], 400);
        }
        parent::before($params);
    }

    protected function refuserAcces(bool $connecte): void
    {
        $code = $connecte ? 403 : 401;
        $message = $connecte ? 'Acc?s interdit' : 'Authentification requise';
        $this->app->jsonHalt(['erreur' => $message], $code);
    }
}
