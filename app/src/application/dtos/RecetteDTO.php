<?php

declare(strict_types=1);

namespace patisserie\application\dtos;

use patisserie\domain\entities\Ingredient;
use patisserie\domain\entities\Recette;

final class RecetteDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly string $categorie,
        public readonly int $preparation,
        public readonly int $cuisson,
        public readonly array $etapes,
        public readonly ?string $image,
        public readonly float $prix,
        public readonly array $ingredients
    ) {
    }

    public static function fromEntity(Recette $recette): self
    {
        return new self(
            $recette->getId(),
            $recette->getNom(),
            $recette->getCategorie(),
            $recette->getPreparation(),
            $recette->getCuisson(),
            explode("\n", $recette->getEtapes()),
            $recette->getImage(),
            $recette->getPrix(),
            array_map(fn (Ingredient $i) => [
                'nom' => $i->getNom(),
                'quantite' => $i->getQuantite(),
                'unite' => $i->getUnite(),
            ], $recette->getIngredients())
        );
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
