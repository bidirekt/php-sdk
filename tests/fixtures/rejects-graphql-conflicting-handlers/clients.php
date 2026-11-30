<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

#[BidirektSchema]
final class PetArgs
{
    #[BidirektField]
    public string $id;
}

#[BidirektSchema]
final class PetByNameArgs
{
    #[BidirektField]
    public string $name;
}

final class ProfileClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: PetArgs::class, returns: ['nullable' => Pet::class, 'name' => 'MaybePet'])]
    public function pet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'adoptPet', returns: Pet::class)]
    public function adopt(): void {}
}

final class SearchClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: PetByNameArgs::class, returns: Pet::class)]
    public function pet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'adoptPet', arguments: PetArgs::class, returns: Pet::class)]
    public function adopt(): void {}
}
