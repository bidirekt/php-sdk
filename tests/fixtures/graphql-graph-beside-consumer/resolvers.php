<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraph;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Owner
{
    #[BidirektField]
    public string $name;
}

#[BidirektGraph('petstore_graph')]
final class PetResolver
{
    #[BidirektGraphqlConsumer(provider: 'owners_api', query: 'owner', returns: Owner::class)]
    public function owner(): void {}
}
