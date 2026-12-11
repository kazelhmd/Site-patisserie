<?php

declare(strict_types=1);

namespace patisserie\application\dtos;

// Entrée = données de carte transmises au paiement (simulé : jamais enregistrées)
final class PaiementDTO
{
    public function __construct(
        public readonly string $idCommande,
        public readonly string $numeroCarte,
        public readonly string $dateExpiration,
        public readonly string $code
    ) {
    }
}
