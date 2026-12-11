<?php

declare(strict_types=1);

namespace patisserie\application\ports\spi;

use patisserie\application\exceptions\PaiementRefuseException;

// Service de paiement externe (Stripe, banque...). Implémenté ici par une simulation.
interface PasserellePaiementInterface
{
    /**
     * Débite la carte et renvoie la référence de la transaction.
     * @throws PaiementRefuseException
     */
    public function debiter(string $numeroCarte, string $dateExpiration, string $code, float $montant): string;
}
