<?php

namespace app\controllers;

class ControleurGestion extends ControleurBase
{
	public function tableauDeBord(): void { parent::dashboard('management'); }
	public function listeDemandes(): void { parent::deliveries('management'); }
	public function detailDemande($id): void { parent::detail('management', $id); }
	public function accepterDemande($id): void { parent::detail('management', $id); }
	public function refuserDemande($id): void { parent::detail('management', $id); }
	public function listeLivreurs(): void { parent::couriers(); }
	public function affecterLivreur($id): void { parent::assignment($id); }
	public function listeLivraisons(): void { parent::deliveries('management', true); }
	public function historiqueLivraisons(): void { parent::deliveries('management', true); }
}
