<?php

namespace app\controllers;

/** La v1 expose les champs de base sous leur forme d'origine. */
class PresentateurLivraisonV1
{
	public static function presenter(array $demande): array
	{
		return $demande;
	}
}
