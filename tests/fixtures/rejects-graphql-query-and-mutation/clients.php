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
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', mutation: 'adoptPet', returns: Pet::class)]
    public function pet(): void {}
}
