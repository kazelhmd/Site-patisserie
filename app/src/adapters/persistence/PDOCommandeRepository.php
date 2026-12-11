<?php

declare(strict_types=1);

namespace patisserie\adapters\persistence;

use DateTimeImmutable;
use patisserie\application\ports\spi\CommandeRepositoryInterface;
use patisserie\domain\entities\Commande;
use patisserie\domain\exceptions\CommandeNonPayableException;
use PDO;

class PDOCommandeRepository implements CommandeRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function save(Commande $commande): void
    {
        $this->pdo->prepare(
            'INSERT INTO commandes (id, recette_id, nom_client, quantite, montant, date_commande, statut)
             VALUES (:id, :recette, :nom, :quantite, :montant, :date, :statut)'
        )->execute([
            'id' => $commande->getId(),
            'recette' => $commande->getIdRecette(),
            'nom' => $commande->getNomClient(),
            'quantite' => $commande->getQuantite(),
            'montant' => $commande->getMontant(),
            'date' => $commande->getDateCommande()->format(DATE_ATOM),
            'statut' => $commande->getStatut(),
        ]);
    }

    public function findById(string $id): ?Commande
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, recette_id, nom_client, quantite, montant, date_commande, statut, date_paiement, ref_transaction
             FROM commandes WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ligne === false) {
            return null;
        }

        return new Commande(
            $ligne['id'],
            (int) $ligne['recette_id'],
            $ligne['nom_client'],
            (int) $ligne['quantite'],
            (float) $ligne['montant'],
            new DateTimeImmutable($ligne['date_commande']),
            $ligne['statut'],
            $ligne['date_paiement'] === null ? null : new DateTimeImmutable($ligne['date_paiement']),
            $ligne['ref_transaction']
        );
    }

    public function enregistrerPaiement(Commande $commande): void
    {
        // La condition sur le statut empêche d'enregistrer deux fois le paiement d'une même commande.
        $stmt = $this->pdo->prepare(
            'UPDATE commandes
             SET statut = :statut, date_paiement = :date, ref_transaction = :ref
             WHERE id = :id AND statut = :enAttente'
        );
        $stmt->execute([
            'statut' => $commande->getStatut(),
            'date' => $commande->getDatePaiement()->format(DATE_ATOM),
            'ref' => $commande->getRefTransaction(),
            'id' => $commande->getId(),
            'enAttente' => Commande::STATUT_EN_ATTENTE,
        ]);
        if ($stmt->rowCount() === 0) {
            throw new CommandeNonPayableException($commande->getId());
        }
    }
}
