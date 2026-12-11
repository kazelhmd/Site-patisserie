<?php

declare(strict_types=1);

namespace patisserie\application\dtos;

// Entrée : le client n'envoie que la recette et la quantité, le prix est calculé côté serveur.
final class CreerCommandeDTO
{
    public function __construct(
        public readonly int $idRecette,
        public readonly string $nomClient,
        public readonly int $quantite
    ) {
    }
}
