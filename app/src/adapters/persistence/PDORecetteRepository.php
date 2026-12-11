<?php

declare(strict_types=1);

namespace patisserie\adapters\persistence;

use patisserie\application\ports\spi\RecetteRepositoryInterface;
use patisserie\domain\entities\Ingredient;
use patisserie\domain\entities\Recette;
use PDO;

class PDORecetteRepository implements RecetteRepositoryInterface
{
    private const COLONNES = 'id, nom, categorie, temps_preparation_min, temps_cuisson_min, etapes, image_url, prix';

    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(): array
    {
        $lignes = $this->pdo->query('SELECT ' . self::COLONNES . ' FROM recettes ORDER BY categorie, nom')
            ->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn (array $l) => $this->versRecette($l, []), $lignes);
    }

    public function findById(int $id): ?Recette
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLONNES . ' FROM recettes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.nom, i.unite, ri.quantite
             FROM recettes_ingredients ri JOIN ingredients i ON i.id = ri.ingredient_id
             WHERE ri.recette_id = :id ORDER BY i.nom'
        );
        $stmt->execute(['id' => $id]);
        $ingredients = array_map(
            fn (array $i) => new Ingredient((int) $i['id'], $i['nom'], $i['unite'], (float) $i['quantite']),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );

        return $this->versRecette($ligne, $ingredients);
    }

    private function versRecette(array $l, array $ingredients): Recette
    {
        return new Recette(
            (int) $l['id'],
            $l['nom'],
            $l['categorie'],
            (int) $l['temps_preparation_min'],
            (int) $l['temps_cuisson_min'],
            $l['etapes'],
            $l['image_url'],
            (float) $l['prix'],
            $ingredients
        );
    }
}
