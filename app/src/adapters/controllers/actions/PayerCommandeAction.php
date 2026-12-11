<?php

declare(strict_types=1);

namespace patisserie\adapters\controllers\actions;

use patisserie\application\dtos\PaiementDTO;
use patisserie\application\exceptions\CommandeIntrouvableException;
use patisserie\application\exceptions\IdentifiantInvalideException;
use patisserie\application\exceptions\PaiementInvalideException;
use patisserie\application\exceptions\PaiementRefuseException;
use patisserie\application\ports\api\ServiceCommandeInterface;
use patisserie\domain\exceptions\CommandeNonPayableException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpException;
use Slim\Exception\HttpNotFoundException;

class PayerCommandeAction
{
    private ServiceCommandeInterface $serviceCommande;

    public function __construct(ServiceCommandeInterface $serviceCommande)
    {
        $this->serviceCommande = $serviceCommande;
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $corps = $request->getParsedBody();
        if (!is_array($corps)
            || !is_string($corps['numeroCarte'] ?? null)
            || !is_string($corps['dateExpiration'] ?? null)
            || !is_string($corps['code'] ?? null)) {
            throw new HttpBadRequestException($request, 'Corps invalide : numeroCarte, dateExpiration et code (texte) sont attendus.');
        }

        $dto = new PaiementDTO($args['id'], $corps['numeroCarte'], $corps['dateExpiration'], $corps['code']);

        try {
            $commande = $this->serviceCommande->payerCommande($dto);
        } catch (IdentifiantInvalideException | PaiementInvalideException $e) {
            throw new HttpBadRequestException($request, $e->getMessage(), $e);
        } catch (CommandeIntrouvableException $e) {
            throw new HttpNotFoundException($request, $e->getMessage(), $e);
        } catch (CommandeNonPayableException $e) {
            throw new HttpException($request, $e->getMessage(), 409, $e);
        } catch (PaiementRefuseException $e) {
            throw new HttpException($request, $e->getMessage(), 402, $e);
        }

        $donnees = [
            'type' => 'resource',
            'commande' => $commande->toArray(),
            'links' => [
                'self' => ['href' => '/commandes/' . $commande->id],
            ],
        ];

        $response->getBody()->write(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
