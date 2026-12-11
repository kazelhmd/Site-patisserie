<?php

declare(strict_types=1);

namespace patisserie\domain\entities;

use DateTimeImmutable;
use patisserie\domain\exceptions\CommandeNonPayableException;

class Commande {

    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_CONFIRMEE = 'confirmee';
    public const STATUT_PRETE = 'prete';
    public const STATUT_ANNULEE = 'annulee';

    public function __construct(
        private string $id,
        private int $idRecette,
        private string $nomClient,
        private int $quantite,
        private float $montant,
        private DateTimeImmutable $dateCommande,
        private string $statut = self::STATUT_EN_ATTENTE,
        private ?DateTimeImmutable $datePaiement = null,
        private ?string $refTransaction = null
    ) {
    }

    public function getId(): string { return $this->id; }
    public function getIdRecette(): int { return $this->idRecette; }
    public function getNomClient(): string { return $this->nomClient; }
    public function getQuantite(): int { return $this->quantite; }
    public function getMontant(): float { return $this->montant; }
    public function getDateCommande(): DateTimeImmutable { return $this->dateCommande; }
    public function getStatut(): string { return $this->statut; }
    public function getDatePaiement(): ?DateTimeImmutable { return $this->datePaiement; }
    public function getRefTransaction(): ?string { return $this->refTransaction; }

    public function verifierPayable(): void
    {
        if ($this->statut !== self::STATUT_EN_ATTENTE) {
            throw new CommandeNonPayableException($this->id);
        }
    }

    public function payer(DateTimeImmutable $date, string $refTransaction): void
    {
        $this->verifierPayable();
        $this->statut = self::STATUT_CONFIRMEE;
        $this->datePaiement = $date;
        $this->refTransaction = $refTransaction;
    }
}
