<?php

namespace app\api\v1;

class LivraisonPresenterV1
{
    public static function presenter(array $livraison): array
    {
        return [
            'id' => (int) $livraison['id'],
            'code_suivi' => $livraison['code_suivi'],
            'etat' => $livraison['etat'],
            'date_creation' => $livraison['date_creation'],
        ];
    }
}
