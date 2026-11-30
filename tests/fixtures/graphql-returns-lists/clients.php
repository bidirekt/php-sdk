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

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pets', returns: ['list' => Pet::class])]
    public function pets(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'maybePets', returns: ['list' => Pet::class, 'nullable' => true])]
    public function maybePets(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'sparsePets', returns: ['list' => Pet::class, 'nullableItems' => true])]
    public function sparsePets(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'anyPets',
        returns: ['list' => Pet::class, 'nullable' => true, 'nullableItems' => true],
    )]
    public function anyPets(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'featuredPets',
        returns: ['list' => Pet::class, 'nullableItems' => true, 'name' => 'FeaturedPets'],
    )]
    public function featuredPets(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', returns: ['nullable' => Pet::class])]
    public function pet(): void {}
}

final class AdoptionClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'adoptPet', returns: ['nullable' => Pet::class])]
    public function adopt(): void {}
}
