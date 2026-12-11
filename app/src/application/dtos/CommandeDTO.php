<?php

declare(strict_types=1);

namespace patisserie\application\dtos;

use patisserie\domain\entities\Commande;

// Sortie = la commande telle qu'elle est renvoyée au client
final class CommandeDTO
{
    public function __construct(
        public readonly string $id,
        public readonly int $idRecette,
        public readonly string $nomClient,
        public readonly int $quantite,
        public readonly float $montant,
        public readonly string $statut,
        public readonly string $dateCommande,
        public readonly ?string $datePaiement,
        public readonly ?string $refTransaction
    ) {
    }

    public static function fromEntity(Commande $commande): self
    {
        return new self(
            $commande->getId(),
            $commande->getIdRecette(),
            $commande->getNomClient(),
            $commande->getQuantite(),
            $commande->getMontant(),
            $commande->getStatut(),
            $commande->getDateCommande()->format(DATE_ATOM),
            $commande->getDatePaiement()?->format(DATE_ATOM),
            $commande->getRefTransaction()
        );
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
