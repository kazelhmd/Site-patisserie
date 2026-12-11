<?php

declare(strict_types=1);

namespace patisserie\domain\entities;

class Ingredient{
    public function __construct(
        private int $id,
        private string $nom,
        private string $unite,
        private ?float $quantite = null   // quantité dans une recette donnée
    )
    {
    }

    public function getId():int {
        return $this->id;
    }

    public function getNom(): string {
        return $this->nom;
    }

    public function getUnite(): string{
        return $this->unite;
    }

    public function getQuantite(): ?float {
        return $this->quantite;
    }
}