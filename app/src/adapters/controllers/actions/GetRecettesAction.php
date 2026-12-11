<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use patisserie\application\ports\api\ServiceRecetteInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class GetRecettesAction
{
    public function __construct(private ServiceRecetteInterface $serviceRecette)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $recettes = $this->serviceRecette->listerRecettes();

        $donnees = [
            'type' => 'collection',
            'count' => count($recettes),
            'recettes' => array_map(fn ($r) => [
                'recette' => $r->toArray(),
                'links' => ['self' => ['href' => '/recettes/' . $r->id]],
            ], $recettes),
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
