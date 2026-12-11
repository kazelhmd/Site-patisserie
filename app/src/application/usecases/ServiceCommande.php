<?php

declare(strict_types=1);

namespace patisserie\application\usecases;

use DateTimeImmutable;
use patisserie\application\dtos\CommandeDTO;
use patisserie\application\dtos\CreerCommandeDTO;
use patisserie\application\dtos\PaiementDTO;
use patisserie\application\exceptions\CommandeIntrouvableException;
use patisserie\application\exceptions\RecetteIntrouvableException;
use patisserie\application\ports\api\ServiceCommandeInterface;
use patisserie\application\ports\spi\CommandeRepositoryInterface;
use patisserie\application\ports\spi\PasserellePaiementInterface;
use patisserie\application\ports\spi\RecetteRepositoryInterface;
use patisserie\application\validators\CommandeValidator;
use patisserie\application\validators\IdentifiantValidator;
use patisserie\application\validators\PaiementValidator;
use patisserie\domain\entities\Commande;
use Ramsey\Uuid\Uuid;

class ServiceCommande implements ServiceCommandeInterface
{
    public function __construct(
        private RecetteRepositoryInterface $recetteRepository,
        private CommandeRepositoryInterface $commandeRepository,
        private PasserellePaiementInterface $passerellePaiement
    ) {
    }

    public function creerCommande(CreerCommandeDTO $dto): CommandeDTO
    {
        CommandeValidator::valider($dto);

        $recette = $this->recetteRepository->findById($dto->idRecette);
        if ($recette === null) {
            throw new RecetteIntrouvableException($dto->idRecette);
        }

        $commande = new Commande(
            Uuid::uuid4()->toString(),
            $recette->getId(),
            trim($dto->nomClient),
            $dto->quantite,
            round($recette->getPrix() * $dto->quantite, 2),
            new DateTimeImmutable()
        );
        $this->commandeRepository->save($commande);

        return CommandeDTO::fromEntity($commande);
    }

    public function afficherCommande(string $idCommande): CommandeDTO
    {
        IdentifiantValidator::valider($idCommande);

        return CommandeDTO::fromEntity($this->trouverCommande($idCommande));
    }

    public function payerCommande(PaiementDTO $paiement): CommandeDTO
    {
        PaiementValidator::valider($paiement);

        $commande = $this->trouverCommande($paiement->idCommande);
        $commande->verifierPayable();

        // shortcut: deux paiements simultanés de la même commande peuvent tous deux être débités
        // (le second est ensuite refusé par enregistrerPaiement) ; avec un vrai prestataire, passer une clé d'idempotence = id de commande.
        $ref = $this->passerellePaiement->debiter(
            str_replace(' ', '', $paiement->numeroCarte),
            $paiement->dateExpiration,
            $paiement->code,
            $commande->getMontant()
        );

        $commande->payer(new DateTimeImmutable(), $ref);
        $this->commandeRepository->enregistrerPaiement($commande);

        return CommandeDTO::fromEntity($commande);
    }

    private function trouverCommande(string $idCommande): Commande
    {
        $commande = $this->commandeRepository->findById($idCommande);
        if ($commande === null) {
            throw new CommandeIntrouvableException($idCommande);
        }
        return $commande;
    }
}
