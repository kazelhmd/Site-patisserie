<?php

declare(strict_types=1);

namespace nrv\domain\entities;

class Ingredient{
    public function __construct(
        private int $id,
        private string $nom,
        private string $unite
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
}