<?php

declare(strict_types=1);

use patisserie\adapters\paiement\PaiementSimule;
use patisserie\application\dtos\CreerCommandeDTO;
use patisserie\application\dtos\PaiementDTO;
use patisserie\application\exceptions\CommandeIntrouvableException;
use patisserie\application\exceptions\CommandeInvalideException;
use patisserie\application\exceptions\PaiementRefuseException;
use patisserie\application\exceptions\RecetteIntrouvableException;
use patisserie\application\usecases\ServiceCommande;
use patisserie\domain\entities\Commande;
use patisserie\domain\entities\Recette;
use patisserie\domain\exceptions\CommandeNonPayableException;
use patisserie\tests\fakes\FakeCommandeRepository;
use patisserie\tests\fakes\FakeRecetteRepository;

beforeEach(function () {
    $this->commandes = new FakeCommandeRepository();
    $this->service = new ServiceCommande(
        new FakeRecetteRepository([new Recette(4, 'Tiramisu', 'Desserts', 20, 0, "a\nb", null, 22.0)]),
        $this->commandes,
        new PaiementSimule()
    );
    $this->commande = $this->service->creerCommande(new CreerCommandeDTO(4, '  Camille  ', 3));
    $this->payer = fn (string $carte = '4242424242424242') => $this->service->payerCommande(
        new PaiementDTO($this->commande->id, $carte, '12/99', '123')
    );
});

it('crée une commande en attente, au prix calculé par le serveur', function () {
    expect($this->commande->statut)->toBe(Commande::STATUT_EN_ATTENTE)
        ->and($this->commande->montant)->toBe(66.0)
        ->and($this->commande->nomClient)->toBe('Camille')
        ->and($this->service->afficherCommande($this->commande->id)->id)->toBe($this->commande->id);
});

it('refuse une commande invalide', function (int $recette, string $nom, int $quantite, string $exception) {
    expect(fn () => $this->service->creerCommande(new CreerCommandeDTO($recette, $nom, $quantite)))
        ->toThrow($exception);
})->with([
    'recette inconnue' => [99, 'Léa', 1, RecetteIntrouvableException::class],
    'nom vide' => [4, '   ', 1, CommandeInvalideException::class],
    'quantité nulle' => [4, 'Léa', 0, CommandeInvalideException::class],
    'quantité trop grande' => [4, 'Léa', 21, CommandeInvalideException::class],
]);

it('confirme la commande quand le paiement simulé est accepté', function () {
    $payee = ($this->payer)('4242 4242 4242 4242');

    expect($payee->statut)->toBe(Commande::STATUT_CONFIRMEE)
        ->and($payee->refTransaction)->toStartWith('SIM-')
        ->and($payee->datePaiement)->not->toBeNull()
        ->and($this->service->afficherCommande($payee->id)->statut)->toBe(Commande::STATUT_CONFIRMEE);
});

it('laisse la commande en attente quand la banque refuse', function (string $carte) {
    expect(fn () => ($this->payer)($carte))->toThrow(PaiementRefuseException::class)
        ->and($this->service->afficherCommande($this->commande->id)->statut)->toBe(Commande::STATUT_EN_ATTENTE);
})->with(['refusée' => '4000000000000002', 'fonds insuffisants' => '4000000000009995']);

it('refuse de payer deux fois la même commande', function () {
    ($this->payer)();
    ($this->payer)();
})->throws(CommandeNonPayableException::class);

it('refuse de payer une commande inconnue', function () {
    $this->service->payerCommande(unPaiement(42));
})->throws(CommandeIntrouvableException::class);
