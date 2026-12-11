<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use patisserie\application\dtos\CreerCommandeDTO;
use patisserie\application\exceptions\CommandeInvalideException;
use patisserie\application\exceptions\RecetteIntrouvableException;
use patisserie\application\ports\api\ServiceCommandeInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

class CreerCommandeAction
{
    public function __construct(private ServiceCommandeInterface $serviceCommande)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $corps = $request->getParsedBody();
        if (!is_array($corps)
            || !is_int($corps['idRecette'] ?? null)
            || !is_string($corps['nomClient'] ?? null)
            || !is_int($corps['quantite'] ?? null)) {
            throw new HttpBadRequestException($request, 'Corps invalide : idRecette (entier), nomClient (texte) et quantite (entier) sont attendus.');
        }

        try {
            $commande = $this->serviceCommande->creerCommande(
                new CreerCommandeDTO($corps['idRecette'], $corps['nomClient'], $corps['quantite'])
            );
        } catch (CommandeInvalideException | RecetteIntrouvableException $e) {
            throw new HttpBadRequestException($request, $e->getMessage(), $e);
        }

        $donnees = [
            'type' => 'resource',
            'commande' => $commande->toArray(),
            'links' => [
                'self' => ['href' => '/commandes/' . $commande->id],
                'payer' => ['href' => '/commandes/' . $commande->id . '/paiement'],
            ],
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Location', '/commandes/' . $commande->id)
            ->withStatus(201);
    }
}
