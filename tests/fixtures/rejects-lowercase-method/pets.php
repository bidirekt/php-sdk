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
    #[BidirektRestProvider(method: 'get', path: '/pets/*', responses: [200 => Pet::class])]
    public function find(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(
        provider: 'shelter_api',
        method: 'Post',
        path: '/pets',
        responses: [201 => Pet::class],
    )]
    public function admit(): void {}
}
