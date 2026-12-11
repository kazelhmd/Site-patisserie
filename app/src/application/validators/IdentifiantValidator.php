<?php

declare(strict_types=1);

namespace patisserie\application\validators;

use patisserie\application\exceptions\IdentifiantInvalideException;
use Ramsey\Uuid\Uuid;

class IdentifiantValidator
{
    public static function valider(string $id): void
    {
        if (!Uuid::isValid($id)) {
            throw new IdentifiantInvalideException($id);
        }
    }
}
