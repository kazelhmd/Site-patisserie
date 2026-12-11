<?php

declare(strict_types=1);

namespace patisserie\application\exceptions;

use Exception;

// La banque (ici simulée) a refusé le débit : la commande reste en attente et peut être repayée.
class PaiementRefuseException extends Exception
{
}
