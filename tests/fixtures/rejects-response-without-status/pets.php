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
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [Pet::class])]
    public function find(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(
        provider: 'shelter_api',
        method: 'GET',
        path: '/residents',
        responses: [
            200 => [Pet::class],
            null,
        ],
    )]
    public function residents(): void {}
}
