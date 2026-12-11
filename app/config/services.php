<?php

use patisserie\adapters\controllers\middlewares\Cors;
use patisserie\adapters\paiement\PaiementSimule;
use patisserie\adapters\persistence\PDOCommandeRepository;
use patisserie\adapters\persistence\PDORecetteRepository;
use patisserie\application\ports\api\ServiceCommandeInterface;
use patisserie\application\ports\api\ServiceRecetteInterface;
use patisserie\application\ports\spi\CommandeRepositoryInterface;
use patisserie\application\ports\spi\PasserellePaiementInterface;
use patisserie\application\ports\spi\RecetteRepositoryInterface;
use patisserie\application\usecases\ServiceCommande;
use patisserie\application\usecases\ServiceRecette;
use Psr\Container\ContainerInterface;

return [
    PDO::class => function (ContainerInterface $c): PDO {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $c->get('host'), $c->get('port'), $c->get('database'));
        return new PDO($dsn, $c->get('username'), $c->get('password'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    },

    // Ports -> implémentations (inversion de dépendances)
    RecetteRepositoryInterface::class => fn (ContainerInterface $c) => new PDORecetteRepository($c->get(PDO::class)),
    CommandeRepositoryInterface::class => fn (ContainerInterface $c) => new PDOCommandeRepository($c->get(PDO::class)),
    // Remplacer ici par un vrai prestataire (Stripe...) le jour venu : rien d'autre à changer.
    PasserellePaiementInterface::class => fn () => new PaiementSimule(),

    ServiceRecetteInterface::class => fn (ContainerInterface $c) => new ServiceRecette($c->get(RecetteRepositoryInterface::class)),
    ServiceCommandeInterface::class => fn (ContainerInterface $c) => new ServiceCommande(
        $c->get(RecetteRepositoryInterface::class),
        $c->get(CommandeRepositoryInterface::class),
        $c->get(PasserellePaiementInterface::class)
    ),

    Cors::class => fn (ContainerInterface $c) => new Cors($c->get('cors.origines')),
];
