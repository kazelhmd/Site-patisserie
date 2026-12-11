<?php

declare(strict_types=1);

namespace patisserie\domain\entities;

class Recette{
    public function __construct(
        private int $id,
        private string $nom,
        private string $categorie,
        private int $preparation,
        private int $cuisson,
        private string $etapes,
        private ?string $img,
        private float $prix,
        // Ingredient[] avec leur quantité, chargés seulement pour le détail d'une recette
        private array $ingredients = []
    )
    {
    }

    public function getId():int {
        return $this->id;
    }

    public function getNom(): string {
        return $this->nom;
    }

    public function getCategorie(): string{
        return $this->categorie;
    }

    public function getPreparation():int {
        return $this->preparation;
    }

    public function getCuisson(): int {
        return $this->cuisson;
    }

    public function getEtapes(): string{
        return $this->etapes;
    }

    public function getImage(): ?string{
        return $this->img;
    }

    public function getPrix(): float {
        return $this->prix;
    }

    public function getIngredients(): array {
        return $this->ingredients;
    }


}