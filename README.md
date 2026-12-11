# Les délices de Nata — Site e-commerce de pâtisserie

Projet portfolio : une boutique en ligne de pâtisseries artisanales. Le client parcourt les gâteaux, les ajoute à son panier, passe commande et paie (paiement **simulé**, aucun argent ne circule).

- **Front** : HTML / CSS / JavaScript sans framework (`index.html`, `src/`)
- **API REST** : PHP 8.5 avec Slim 4, architecture hexagonale (`app/`)
- **Base de données** : PostgreSQL 18
- **Lancement** : Docker Compose

---

## Lancer le projet

### Prérequis
- Docker et Docker Compose (`sudo apt install docker.io docker-compose-v2` sous Ubuntu/Debian)

### 1. Configurer l'environnement
Copier `.env.dist` en `.env` à la racine puis le remplir, **sans espaces autour du `=`** :

```env
POSTGRES_DB=patisserie
POSTGRES_USER=nata
POSTGRES_PASSWORD=un_mot_de_passe
# Facultatif : origines autorisées à appeler l'API (CORS), séparées par des virgules
# CORS_ORIGINS=http://localhost:31000
```

### 2. Démarrer
```bash
docker compose up -d --build
```
Le premier démarrage prend quelques minutes (construction de l'image PHP et `composer install`).

| Service | URL | Rôle |
|---|---|---|
| Site | http://localhost:31000 | Front servi par nginx |
| API | http://localhost:31001 | API REST PHP |
| Adminer | http://localhost:31002 | Interface web de la base (serveur `nataPatisserie.db`, système PostgreSQL) |

La base n'est pas exposée : seuls l'API et Adminer y accèdent, via le réseau Docker `patisserie.net`.

### Commandes utiles
```bash
docker compose logs -f api.Patisserie                # journal de l'API
docker compose exec api.Patisserie vendor/bin/pest   # lancer les tests
docker compose down                                  # arrêter
docker compose down -v                               # arrêter et effacer la base
```

> `app/sql/recettes.sql` n'est exécuté qu'au **premier** démarrage (volume de données vide). Après une modification du SQL : `docker compose down -v` puis `docker compose up -d` (les commandes enregistrées sont perdues).

---

## Parcours utilisateur

1. **Boutique** : la page charge les pâtisseries depuis `GET /recettes` et les affiche en grille.
2. **Fiche recette** : un clic sur une photo ouvre le détail (ingrédients, étapes) via `GET /recettes/{id}`.
3. **Panier** : « Ajouter » remplit le panier (1 à 20 pièces par gâteau). Il est conservé dans le navigateur (`localStorage`).
4. **Commande et paiement** : le client saisit son nom et sa carte. Chaque ligne du panier devient une commande (`POST /commandes`), puis elle est payée (`POST /commandes/{id}/paiement`).
5. **Confirmation** : le site affiche les numéros de commande (UUID), à garder pour le retrait du samedi.

Si la carte est refusée, la commande déjà créée reste dans le panier et sera repayée au prochain essai, sans doublon.

### Cartes de test (paiement simulé)
| Numéro | Résultat |
|---|---|
| `4242 4242 4242 4242` (ou tout autre numéro de 16 chiffres) | Accepté |
| `4000 0000 0000 0002` | Refusé par la banque |
| `4000 0000 0000 9995` | Fonds insuffisants |

Date d'expiration au format `MM/AA`, non dépassée. Code de 3 chiffres.

---

## L'API

Toutes les réponses sont en JSON et contiennent des liens (`links`) vers les actions possibles.

| Méthode | Route | Description |
|---|---|---|
| GET | `/` | Point d'entrée, liens vers les ressources |
| GET | `/recettes` | Liste des recettes |
| GET | `/recettes/{id}` | Détail d'une recette, avec ingrédients et étapes |
| POST | `/commandes` | Crée une commande : `{"idRecette": 4, "nomClient": "Léa", "quantite": 2}` |
| GET | `/commandes/{uuid}` | Consulte une commande |
| POST | `/commandes/{uuid}/paiement` | Paie : `{"numeroCarte": "4242…", "dateExpiration": "12/30", "code": "123"}` |

**Règles métier**
- Le **prix est calculé par le serveur** (prix de la recette × quantité), jamais envoyé par le client.
- Quantité : de 1 à 20. Nom du client : obligatoire, 120 caractères au plus.
- Il n'y a pas de comptes clients : l'UUID de la commande sert de lien privé.
- Une commande passe de `en_attente` à `confirmee` au paiement. Elle ne peut pas être payée deux fois.
- Les données de carte ne sont jamais enregistrées.

**Codes de réponse**

| Code | Signification |
|---|---|
| 200 / 201 | Succès / commande créée |
| 400 | Données invalides |
| 404 | Recette ou commande introuvable |
| 402 | Paiement refusé |
| 409 | Commande déjà payée |
| 500 | Erreur interne (aucun détail technique n'est renvoyé au client, il reste dans le journal) |

Le CORS n'autorise que les origines listées dans `CORS_ORIGINS` (par défaut `http://localhost:31000` et `http://127.0.0.1:31000`).

---

## Architecture du backend

Architecture hexagonale (ports et adaptateurs) : le métier ne dépend ni de la base, ni du framework, ni du prestataire de paiement.

```
app/
├── public/index.php           Point d'entrée HTTP
├── config/
│   ├── bootstrap.php          Création de l'app Slim, middlewares, gestion des erreurs
│   ├── api.php                Routes
│   ├── services.php           Injection de dépendances (ports → implémentations)
│   └── settings.php           Paramètres lus dans .env
├── sql/recettes.sql           Schéma et données de départ
├── src/
│   ├── domain/                Cœur métier
│   │   ├── entities/          Commande, Recette, Ingredient
│   │   └── exceptions/
│   ├── application/           Cas d'usage
│   │   ├── usecases/          ServiceRecette, ServiceCommande
│   │   ├── ports/api/         Interfaces des services (appelées par les contrôleurs)
│   │   ├── ports/spi/         Interfaces des dépendances externes (dépôts, paiement)
│   │   ├── dtos/              Objets d'entrée et de sortie
│   │   ├── validators/        Validation des commandes, paiements, identifiants
│   │   └── exceptions/
│   └── adapters/              Branchements techniques
│       ├── controllers/       Actions Slim (une classe par route) et middleware CORS
│       ├── persistence/       Dépôts PDO PostgreSQL
│       ├── paiement/          PaiementSimule
│       └── config/            Construction du conteneur PHP-DI
└── tests/                     Tests Pest (services et validateurs, avec dépôts en mémoire)
```

**Le trajet d'une requête** (paiement par exemple) :
`PayerCommandeAction` vérifie la forme du corps → `ServiceCommande::payerCommande` valide la carte, charge la commande et vérifie qu'elle est payable → `PasserellePaiementInterface::debiter` → `Commande::payer` → `CommandeRepositoryInterface::enregistrerPaiement`.

**Brancher un vrai prestataire de paiement** (Stripe…) : écrire une classe qui implémente `PasserellePaiementInterface`, puis la déclarer dans `config/services.php` à la place de `PaiementSimule`. Rien d'autre ne change.

### Base de données
- `recettes` : nom, catégorie, temps de préparation et de cuisson, étapes (une par ligne), image, prix
- `ingredients` : nom, unité
- `recettes_ingredients` : quantité de chaque ingrédient par recette
- `commandes` : UUID, recette, client, quantité, montant figé à la commande, statut, date et référence de paiement

---

## Le front

- `index.html` : structure de la page (en-tête, bannière, arguments, boutique, contact) et fenêtres (`<dialog>`) pour le détail, le panier et le paiement
- `src/style.css` : thème (crème `#F2E6D9`, brun `#2c1a0e`, rose `#c9796a`, polices Playfair Display et DM Sans)
- `src/app.js` : appels à l'API, affichage de la boutique, panier, commande et paiement
- `src/ressources/` : images

Le front appelle l'API sur le port 31001 de la même machine (`location.hostname:31001`).

---

## Tests

```bash
docker compose exec api.Patisserie vendor/bin/pest
```

Ils couvrent la création et le paiement de commande (prix calculé, refus de banque, double paiement, commande inconnue) et les validateurs (UUID, carte, date d'expiration). Ils utilisent des dépôts en mémoire, sans base de données.

> Les tests demandent PHP ≥ 8.5 : lancez-les dans le conteneur plutôt qu'avec le PHP de votre machine.
