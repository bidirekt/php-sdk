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
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: ['2xx' => Pet::class])]
    public function find(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [-200 => null, true => null])]
    public function list(): void {}
}
