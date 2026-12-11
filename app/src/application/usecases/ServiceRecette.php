<?php

declare(strict_types=1);

namespace patisserie\application\usecases;

use patisserie\application\dtos\RecetteDTO;
use patisserie\application\exceptions\RecetteIntrouvableException;
use patisserie\application\ports\api\ServiceRecetteInterface;
use patisserie\application\ports\spi\RecetteRepositoryInterface;

class ServiceRecette implements ServiceRecetteInterface
{
    public function __construct(private RecetteRepositoryInterface $recetteRepository)
    {
    }

    public function listerRecettes(): array
    {
        return array_map([RecetteDTO::class, 'fromEntity'], $this->recetteRepository->findAll());
    }

    public function afficherRecette(int $id): RecetteDTO
    {
        $recette = $this->recetteRepository->findById($id);
        if ($recette === null) {
            throw new RecetteIntrouvableException($id);
        }
        return RecetteDTO::fromEntity($recette);
    }
}
