<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// Point d'entrée de l'API : le client découvre les autres routes en suivant ces liens.
class AccueilAction
{
    public function __invoke(Request $request, Response $response): Response
    {
        $donnees = [
            'type' => 'resource',
            'links' => [
                'self' => ['href' => '/'],
                'recettes' => ['href' => '/recettes'],
                'commandes' => ['href' => '/commandes'],
            ],
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
