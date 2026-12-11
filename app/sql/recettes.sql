-- ============================================================
-- Recettes : tables + quelques données de base (noms en français)
-- Usage : psql -d patisserie -f recettes.sql
-- Indépendant de schema.sql / data.sql
-- ============================================================

BEGIN;

DROP TABLE IF EXISTS commandes CASCADE;
DROP TABLE IF EXISTS recettes_ingredients CASCADE;
DROP TABLE IF EXISTS recettes CASCADE;
DROP TABLE IF EXISTS ingredients CASCADE;

-- Ingrédients (l'unité est définie une fois ici)
CREATE TABLE ingredients (
    id    INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom   VARCHAR(80) NOT NULL UNIQUE,
    unite VARCHAR(20) NOT NULL          -- g, ml, pièce, sachet, pincée
);

-- Recettes
CREATE TABLE recettes (
    id                    INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom                   VARCHAR(120) NOT NULL UNIQUE,
    categorie             VARCHAR(40)  NOT NULL,            -- Crêpes, Gâteaux, Desserts
    temps_preparation_min SMALLINT     NOT NULL CHECK (temps_preparation_min >= 0),
    temps_cuisson_min     SMALLINT     NOT NULL DEFAULT 0 CHECK (temps_cuisson_min >= 0),
    etapes                TEXT         NOT NULL,            -- une étape par ligne
    image_url             VARCHAR(255),                     -- chemin de l'image de la recette
    prix                  NUMERIC(6,2) NOT NULL CHECK (prix > 0)  -- prix de vente d'une pièce
);

-- Quantités d'ingrédients par recette
CREATE TABLE recettes_ingredients (
    recette_id    INTEGER       NOT NULL REFERENCES recettes(id)    ON DELETE CASCADE,
    ingredient_id INTEGER       NOT NULL REFERENCES ingredients(id) ON DELETE RESTRICT,
    quantite      NUMERIC(8,2)  NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (recette_id, ingredient_id)
);

-- Commandes (un client commande une recette / un gâteau)
CREATE TABLE commandes (
    -- UUID : l'identifiant sert aussi de lien privé vers la commande (pas de comptes clients)
    id            UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    recette_id    INTEGER      NOT NULL REFERENCES recettes(id) ON DELETE RESTRICT,
    nom_client    VARCHAR(120) NOT NULL,
    quantite      SMALLINT     NOT NULL DEFAULT 1 CHECK (quantite > 0),
    montant       NUMERIC(8,2) NOT NULL CHECK (montant > 0),   -- figé à la commande
    date_commande TIMESTAMPTZ  NOT NULL DEFAULT now(),
    date_paiement TIMESTAMPTZ,
    ref_transaction VARCHAR(40),                                -- référence renvoyée par le service de paiement
    statut        VARCHAR(20)  NOT NULL DEFAULT 'en_attente'
                  CHECK (statut IN ('en_attente', 'confirmee', 'prete', 'annulee'))
);

-- ------------------------------------------------------------
-- Ingrédients
-- ------------------------------------------------------------
INSERT INTO ingredients (nom, unite) VALUES
('Farine',                 'g'),
('Sucre',                  'g'),
('Œufs',                   'pièce'),
('Lait',                   'ml'),
('Beurre',                 'g'),
('Sel',                    'pincée'),
('Levure chimique',        'sachet'),
('Yaourt nature',          'g'),
('Huile de tournesol',     'ml'),
('Citron',                 'pièce'),
('Mascarpone',             'g'),
('Café fort',              'ml'),
('Biscuits à la cuillère', 'pièce'),
('Cacao amer',             'g'),
('Chocolat noir',          'g');

-- ------------------------------------------------------------
-- Recettes
-- ------------------------------------------------------------
INSERT INTO recettes (nom, categorie, temps_preparation_min, temps_cuisson_min, etapes, image_url, prix) VALUES
('Crêpes', 'Crêpes', 10, 20, E'Mélanger la farine, le sucre et le sel.\nAjouter les œufs, puis le lait petit à petit en fouettant.\nIncorporer le beurre fondu.\nLaisser reposer la pâte 30 minutes.\nCuire chaque crêpe 1 à 2 minutes par face dans une poêle chaude.', '/src/ressources/crepes.jpg', 8.50),
('Gâteau au yaourt', 'Gâteaux', 10, 35, E'Préchauffer le four à 180 °C.\nMélanger le yaourt, le sucre et les œufs.\nAjouter la farine, la levure puis l''huile.\nVerser dans un moule beurré.\nCuire 35 minutes.', '/src/ressources/gateau-au-yaourt.jpg', 14.00),
('Cake au citron', 'Gâteaux', 15, 45, E'Préchauffer le four à 170 °C.\nFouetter le beurre mou avec le sucre.\nAjouter les œufs un à un, puis le zeste et le jus des citrons.\nIncorporer la farine, la levure et le sel.\nVerser dans un moule à cake et cuire 45 minutes.', '/src/ressources/cake-au-citron.jpg', 16.00),
('Tiramisu', 'Desserts', 20, 0, E'Séparer les blancs des jaunes d''œufs.\nFouetter les jaunes avec le sucre, puis ajouter le mascarpone.\nMonter les blancs en neige et les incorporer délicatement.\nTremper rapidement les biscuits dans le café.\nAlterner couches de biscuits et de crème dans un plat.\nSaupoudrer de cacao et réfrigérer au moins 4 heures.', '/src/ressources/tiramisu.jpg', 22.00),
('Mousse au chocolat', 'Desserts', 20, 0, E'Faire fondre le chocolat avec le beurre au bain-marie.\nSéparer les blancs des jaunes d''œufs.\nIncorporer les jaunes au chocolat tiède.\nMonter les blancs en neige avec le sucre et une pincée de sel.\nMélanger délicatement aux blancs, puis réfrigérer 3 heures.', '/src/ressources/mousse-au-chocolat.jpg', 18.00);

-- ------------------------------------------------------------
-- Ingrédients par recette
-- ------------------------------------------------------------
INSERT INTO recettes_ingredients (recette_id, ingredient_id, quantite)
SELECT r.id, i.id, v.qte
FROM (VALUES
    -- Crêpes
    ('Crêpes', 'Farine',   250),
    ('Crêpes', 'Œufs',       3),
    ('Crêpes', 'Lait',     500),
    ('Crêpes', 'Beurre',    50),
    ('Crêpes', 'Sucre',     20),
    ('Crêpes', 'Sel',        1),
    -- Gâteau au yaourt
    ('Gâteau au yaourt', 'Yaourt nature',      125),
    ('Gâteau au yaourt', 'Sucre',              150),
    ('Gâteau au yaourt', 'Farine',             190),
    ('Gâteau au yaourt', 'Huile de tournesol',  60),
    ('Gâteau au yaourt', 'Œufs',                 3),
    ('Gâteau au yaourt', 'Levure chimique',      1),
    -- Cake au citron
    ('Cake au citron', 'Farine',          200),
    ('Cake au citron', 'Sucre',           150),
    ('Cake au citron', 'Beurre',          125),
    ('Cake au citron', 'Œufs',              3),
    ('Cake au citron', 'Citron',            2),
    ('Cake au citron', 'Levure chimique',   1),
    ('Cake au citron', 'Sel',               1),
    -- Tiramisu
    ('Tiramisu', 'Mascarpone',             250),
    ('Tiramisu', 'Œufs',                     3),
    ('Tiramisu', 'Sucre',                   80),
    ('Tiramisu', 'Café fort',              250),
    ('Tiramisu', 'Biscuits à la cuillère',  24),
    ('Tiramisu', 'Cacao amer',              20),
    -- Mousse au chocolat
    ('Mousse au chocolat', 'Chocolat noir', 200),
    ('Mousse au chocolat', 'Œufs',            6),
    ('Mousse au chocolat', 'Beurre',         30),
    ('Mousse au chocolat', 'Sucre',          30),
    ('Mousse au chocolat', 'Sel',             1)
) AS v(recette_nom, ingredient_nom, qte)
JOIN recettes    r ON r.nom = v.recette_nom
JOIN ingredients i ON i.nom = v.ingredient_nom;

-- ------------------------------------------------------------
-- Commandes (exemples)
-- ------------------------------------------------------------
INSERT INTO commandes (recette_id, nom_client, quantite, montant, date_commande, statut)
SELECT r.id, v.nom_client, v.quantite, r.prix * v.quantite, v.date_commande::timestamptz, v.statut
FROM (VALUES
    ('Tiramisu',       'Camille Martin', 2, '2026-12-04 18:30:00+01', 'prete'),
    ('Cake au citron', 'Lucas Bernard',  1, '2026-12-05 10:15:00+01', 'confirmee'),
    ('Crêpes',         'Sofia Petit',    3, '2026-12-06 09:00:00+01', 'confirmee')
) AS v(recette_nom, nom_client, quantite, date_commande, statut)
JOIN recettes r ON r.nom = v.recette_nom;

COMMIT;

-- Exemple : afficher une recette avec ses ingrédients
-- SELECT r.nom, i.nom AS ingredient, ri.quantite, i.unite
-- FROM recettes r
-- JOIN recettes_ingredients ri ON ri.recette_id = r.id
-- JOIN ingredients i ON i.id = ri.ingredient_id
-- WHERE r.nom = 'Tiramisu';
