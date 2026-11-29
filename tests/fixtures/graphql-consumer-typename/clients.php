<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektSchema;

enum SearchHitTypename: string
{
    case Pet = 'Pet';
    case Toy = 'Toy';
}

#[BidirektSchema]
final class SearchHit
{
    #[BidirektField]
    public SearchHitTypename $__typename;
}

final class SearchClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'search', returns: [SearchHit::class])]
    public function search(): void {}
}
