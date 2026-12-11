<?php

declare(strict_types=1);

namespace patisserie\application\ports\api;

use patisserie\application\dtos\CommandeDTO;
use patisserie\application\dtos\CreerCommandeDTO;
use patisserie\application\dtos\PaiementDTO;

interface ServiceCommandeInterface
{
    public function creerCommande(CreerCommandeDTO $commande): CommandeDTO;

    public function afficherCommande(string $idCommande): CommandeDTO;

    public function payerCommande(PaiementDTO $paiement): CommandeDTO;
}
