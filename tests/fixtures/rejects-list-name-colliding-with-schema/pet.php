<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

#[BidirektSchema]
final class PetList
{
    #[BidirektField]
    public int $total;
}

final class PetsController
{
    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => ['list' => Pet::class, 'name' => 'PetList']])]
    public function list(): void {}
}
