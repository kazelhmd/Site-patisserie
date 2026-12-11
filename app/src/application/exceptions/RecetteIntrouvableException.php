<?php

declare(strict_types=1);

namespace patisserie\application\exceptions;

use Exception;

class RecetteIntrouvableException extends Exception
{
    public function __construct(int $id)
    {
        parent::__construct("Recette introuvable : $id");
    }
}
