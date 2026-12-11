<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;

use patisserie\adapters\config\ContainerConfig;

use patisserie\adapters\controllers\middlewares\Cors;

// Les tests peuvent fournir leur propre $container (dépôts en mémoire, sans base ni .env).
if (!isset($container)) {
    // .env est monté en /var/.env par docker compose
    $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/../../', '.env');
    $dotenv->load();
    $dotenv->required(['POSTGRES_DB', 'POSTGRES_USER', 'POSTGRES_PASSWORD'])->notEmpty();

    $container = ContainerConfig::build();
}

$app = AppFactory::createFromContainer($container);
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// Les détails techniques (fichier, ligne, requête SQL...) partent dans le journal du serveur, jamais au client.
$errorMiddleware = $app->addErrorMiddleware(false, true, false);
$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->forceContentType('application/json');
$errorHandler->registerErrorRenderer(
    'application/json',
    function ($exception, $displayErrorDetails) {
        $message = $exception instanceof HttpException
            ? $exception->getMessage()
            : 'Erreur interne du serveur.';

        return json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    }
);

// Ajouté après le middleware d'erreurs pour l'englober : les réponses 400/404 ont aussi les en-têtes CORS.
$app->add(Cors::class);


$routes = require __DIR__ . '/api.php';
$routes($app);

$app->options(
    '/{routes:.+}',
    function (Request $request, Response $response): Response {
        return $response;
    }
);

return $app;
