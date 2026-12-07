<?php

namespace app\controllers;

class ControleurLivreur extends ControleurBase
{
	public function tableauDeBord(): void { parent::dashboard('courier'); }
	public function listeMissions(): void { parent::deliveries('courier'); }
	public function detailMission($id): void { parent::detail('courier', $id); }
	public function mettreAJourMission($id): void { parent::updateMission($id); }
	public function confirmerCollecte($id): void { parent::updateMission($id); }
	public function demarrerTransport($id): void { parent::updateMission($id); }
	public function confirmerLivraison($id): void { parent::updateMission($id); }
	public function signalerEchec($id): void { parent::updateMission($id); }
	public function historiqueMissions(): void { parent::deliveries('courier'); }
}
