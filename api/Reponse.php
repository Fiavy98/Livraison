<?php

namespace app\api;

use flight\Engine;

class Reponse
{
    public static function ok(Engine $app, $data, int $code = 200): void
    {
        $app->json($data, $code);
    }

    public static function erreur(Engine $app, string $message, int $code): void
    {
        self::ok($app, ['erreur' => $message], $code);
    }
}
