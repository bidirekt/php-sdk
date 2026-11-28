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
    #[BidirektRestProvider(path: '/pets/*', responses: [200 => Pet::class])]
    public function find(): void {}

    #[BidirektRestProvider(method: 'GET', responses: [200 => [Pet::class]])]
    public function list(): void {}

    #[BidirektRestProvider(method: 'DELETE', path: '/pets/*')]
    public function remove(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(method: 'GET', path: '/residents', responses: [200 => [Pet::class]])]
    public function residents(): void {}
}
