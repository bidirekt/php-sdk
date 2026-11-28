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
    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => [Pet::class]])]
    public function list(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(
        provider: 'shelter_api',
        method: 'GET',
        path: '/residents',
        responses: [200 => ['list' => Pet::class]],
    )]
    public function residents(): void {}
}
