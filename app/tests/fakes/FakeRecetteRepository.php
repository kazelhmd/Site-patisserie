<?php

declare(strict_types=1);

namespace patisserie\tests\fakes;

use patisserie\application\ports\spi\RecetteRepositoryInterface;
use patisserie\domain\entities\Recette;

class FakeRecetteRepository implements RecetteRepositoryInterface
{
    /** @param Recette[] $recettes */
    public function __construct(private array $recettes = [])
    {
    }

    public function findAll(): array
    {
        return $this->recettes;
    }

    public function findById(int $id): ?Recette
    {
        foreach ($this->recettes as $r) {
            if ($r->getId() === $id) {
                return $r;
            }
        }
        return null;
    }
}
