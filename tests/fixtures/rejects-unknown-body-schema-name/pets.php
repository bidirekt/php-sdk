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
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => 'Pett'])]
    public function find(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(provider: 'shelter_api', method: 'POST', path: '/residents', request: 'NewPet', responses: [201 => ['Pets']])]
    public function admit(): void {}
}
