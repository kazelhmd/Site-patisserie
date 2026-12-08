<?php

declare(strict_types=1);

namespace nrv\domain\entities;

use DateTimeImmutable;

class Commande {

    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_CONFIRMEE = 'confirmee';
    public const STATUT_PRETE = 'prete';
    public const STATUT_ANNULEE = 'annulee';


    private string $idCommande;
    private string $idUtilisateur;
    private string $statut;
    private float $montantTotal;
    private DateTimeImmutable $dateCommande;
    private ?DateTimeImmutable $datePaiement;

    private array $billets = [];

    public function __construct(
        string $id,
        string $idRecette,
        string $nomClient,
        DateTimeImmutable $dateCommande,
        string $statut = self::STATUT_EN_ATTENTE
    ) {
    }

    public function getIdCommande(): string { return $this->idCommande; }
    public function getIdUtilisateur(): string { return $this->idUtilisateur; }
    public function getStatut(): string { return $this->statut; }
    public function getMontantTotal(): float { return $this->montantTotal; }
    public function getDateCommande(): DateTimeImmutable { return $this->dateCommande; }
    public function getDatePaiement(): ?DateTimeImmutable { return $this->datePaiement; }



}