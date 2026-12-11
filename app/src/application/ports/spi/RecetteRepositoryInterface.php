<?php

declare(strict_types=1);

namespace patisserie\application\ports\spi;

use patisserie\domain\entities\Recette;

interface RecetteRepositoryInterface
{
    /** @return Recette[] sans leurs ingrédients */
    public function findAll(): array;

    public function findById(int $id): ?Recette;
}
