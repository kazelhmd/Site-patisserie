<?php

declare(strict_types=1);

namespace patisserie\tests\fakes;

use patisserie\application\ports\spi\CommandeRepositoryInterface;
use patisserie\domain\entities\Commande;

class FakeCommandeRepository implements CommandeRepositoryInterface
{
    /** @var array<string, Commande> */
    public array $commandes = [];

    public function save(Commande $commande): void
    {
        $this->commandes[$commande->getId()] = clone $commande;
    }

    public function findById(string $id): ?Commande
    {
        return isset($this->commandes[$id]) ? clone $this->commandes[$id] : null;
    }

    public function enregistrerPaiement(Commande $commande): void
    {
        $this->commandes[$commande->getId()] = clone $commande;
    }
}
