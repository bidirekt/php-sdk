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
    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'tags',
        returns: ['type' => 'string[]', 'name' => 'Tags'],
    )]
    public function tags(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'pet',
        returns: ['type' => Pet::class, 'name' => 'MyPet'],
    )]
    public function pet(): void {}
}
