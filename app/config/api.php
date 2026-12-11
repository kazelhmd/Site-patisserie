<?php

declare(strict_types=1);

use Slim\App;

use patisserie\adapters\controllers\actions\AccueilAction;
use patisserie\adapters\controllers\actions\CreerCommandeAction;
use patisserie\adapters\controllers\actions\GetCommandeAction;
use patisserie\adapters\controllers\actions\GetRecetteAction;
use patisserie\adapters\controllers\actions\GetRecettesAction;
use patisserie\adapters\controllers\actions\PayerCommandeAction;

return static function (App $app): void {
    $app->get('/', AccueilAction::class)->setName('Accueil');
    $app->get('/recettes[/]', GetRecettesAction::class)->setName('GetRecettes');
    $app->get('/recettes/{id:[0-9]+}[/]', GetRecetteAction::class)->setName('GetRecette');
    $app->post('/commandes[/]', CreerCommandeAction::class)->setName('CreerCommande');
    $app->get('/commandes/{id}[/]', GetCommandeAction::class)->setName('GetCommande');
    $app->post('/commandes/{id}/paiement[/]', PayerCommandeAction::class)->setName('PayerCommande');
};
