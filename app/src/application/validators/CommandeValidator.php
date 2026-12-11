<?php

declare(strict_types=1);

namespace patisserie\application\validators;

use patisserie\application\dtos\CreerCommandeDTO;
use patisserie\application\exceptions\CommandeInvalideException;

class CommandeValidator
{
    public const QUANTITE_MAX = 20;

    public static function valider(CreerCommandeDTO $commande): void
    {
        $nom = trim($commande->nomClient);
        if ($nom === '' || mb_strlen($nom) > 120) {
            throw new CommandeInvalideException('Nom du client obligatoire (120 caractères au plus).');
        }

        if ($commande->quantite < 1 || $commande->quantite > self::QUANTITE_MAX) {
            throw new CommandeInvalideException('Quantité invalide : entre 1 et ' . self::QUANTITE_MAX . '.');
        }
    }
}
