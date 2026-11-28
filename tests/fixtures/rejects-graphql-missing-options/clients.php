<?php

use Bidirekt\PhpSdk\BidirektGraph;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet')]
    public function pet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', returns: 'boolean')]
    public function deletePet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pets', returns: 'Pet[]')]
    public function pets(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'owner', arguments: 42, returns: 'boolean')]
    public function owner(): void {}
}

#[BidirektGraph('')]
final class EmptyGraph
{
}
