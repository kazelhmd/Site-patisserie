<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use patisserie\application\exceptions\CommandeIntrouvableException;
use patisserie\application\exceptions\IdentifiantInvalideException;
use patisserie\application\ports\api\ServiceCommandeInterface;
use patisserie\domain\entities\Commande;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;

class GetCommandeAction
{
    public function __construct(private ServiceCommandeInterface $serviceCommande)
    {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        try {
            $commande = $this->serviceCommande->afficherCommande($args['id']);
        } catch (IdentifiantInvalideException $e) {
            throw new HttpBadRequestException($request, $e->getMessage(), $e);
        } catch (CommandeIntrouvableException $e) {
            throw new HttpNotFoundException($request, $e->getMessage(), $e);
        }

        $liens = [
            'self' => ['href' => '/commandes/' . $commande->id],
            'recette' => ['href' => '/recettes/' . $commande->idRecette],
        ];
        // Le lien de paiement n'est proposé que tant que la commande attend d'être payée.
        if ($commande->statut === Commande::STATUT_EN_ATTENTE) {
            $liens['payer'] = ['href' => '/commandes/' . $commande->id . '/paiement'];
        }

        $donnees = [
            'type' => 'resource',
            'commande' => $commande->toArray(),
            'links' => $liens,
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
