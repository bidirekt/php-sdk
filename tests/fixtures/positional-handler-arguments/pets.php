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
    #[BidirektRestProvider('GET', '/pets/*', [200 => Pet::class, 404 => null])]
    public function find(): void {}

    #[BidirektRestProvider('PUT', '/pets/*', [204 => null], Pet::class)]
    public function replace(): void {}

    #[BidirektRestProvider('POST', '/pets', request: Pet::class, responses: [201 => Pet::class])]
    public function create(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer('shelter_api', 'GET', '/residents', [200 => [Pet::class]])]
    public function residents(): void {}

    #[BidirektRestConsumer('shelter_api', 'POST', '/residents', [201 => null], null)]
    public function admit(): void {}
}
