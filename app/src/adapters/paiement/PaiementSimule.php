<?php

declare(strict_types=1);

namespace patisserie\adapters\paiement;

use patisserie\application\exceptions\PaiementRefuseException;
use patisserie\application\ports\spi\PasserellePaiementInterface;

// Simulation d'un prestataire de paiement : aucun argent ne circule, aucune donnée de carte n'est conservée.
// Cartes de test (à la manière de Stripe) :
//   4000 0000 0000 0002 -> refusée
//   4000 0000 0000 9995 -> fonds insuffisants
//   toute autre carte valide -> acceptée
class PaiementSimule implements PasserellePaiementInterface
{
    private const REFUS = [
        '4000000000000002' => 'Paiement refusé par la banque.',
        '4000000000009995' => 'Paiement refusé : fonds insuffisants.',
    ];

    public function debiter(string $numeroCarte, string $dateExpiration, string $code, float $montant): string
    {
        if (isset(self::REFUS[$numeroCarte])) {
            throw new PaiementRefuseException(self::REFUS[$numeroCarte]);
        }

        return 'SIM-' . strtoupper(bin2hex(random_bytes(8)));
    }
}
