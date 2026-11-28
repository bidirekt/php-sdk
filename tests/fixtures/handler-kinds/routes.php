<?php

use Bidirekt\PhpSdk\BidirektRestConsumer;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

final class PetsController
{
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => Pet::class, 404 => null])]
    public function find(int $id): Pet
    {
        return new Pet();
    }
}

#[BidirektRestConsumer(provider: 'shelter_api', method: 'GET', path: '/residents', responses: [200 => [Pet::class]])]
function residents(): array
{
    return [];
}

$app->post('/pets', #[BidirektRestProvider(method: 'POST', path: '/pets', request: Pet::class, responses: [201 => Pet::class])] function ($request, $response) {
    return $response;
});

$app->delete('/pets/{id}', #[BidirektRestProvider(method: 'DELETE', path: '/pets/*', responses: [204 => null])] fn ($request, $response) => $response);

$adopt = #[BidirektRestConsumer(provider: 'shelter_api', method: 'POST', path: '/adoptions', request: Pet::class, responses: [201 => null])] static function (Pet $pet): void {
};

$release = #[BidirektRestConsumer(provider: 'shelter_api', method: 'DELETE', path: '/adoptions/*', responses: [204 => null])] static fn (int $id) => null;
