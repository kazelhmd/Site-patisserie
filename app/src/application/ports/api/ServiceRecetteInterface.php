<?php

declare(strict_types=1);

namespace patisserie\application\ports\api;

use patisserie\application\dtos\RecetteDTO;

interface ServiceRecetteInterface
{
    /** @return RecetteDTO[] */
    public function listerRecettes(): array;

    public function afficherRecette(int $id): RecetteDTO;
}
