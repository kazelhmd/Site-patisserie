<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use patisserie\application\exceptions\RecetteIntrouvableException;
use patisserie\application\ports\api\ServiceRecetteInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

class GetRecetteAction
{
    public function __construct(private ServiceRecetteInterface $serviceRecette)
    {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        try {
            $recette = $this->serviceRecette->afficherRecette((int) $args['id']);
        } catch (RecetteIntrouvableException $e) {
            throw new HttpNotFoundException($request, $e->getMessage(), $e);
        }

        $donnees = [
            'type' => 'resource',
            'recette' => $recette->toArray(),
            'links' => [
                'self' => ['href' => '/recettes/' . $recette->id],
                'commander' => ['href' => '/commandes'],
            ],
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
