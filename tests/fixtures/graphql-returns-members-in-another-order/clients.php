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
final class Owner
{
    #[BidirektField]
    public string $email;
}

final class SearchClient
{
    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'search',
        returns: ['list' => ['union' => ['Pet' => Pet::class, 'Owner' => Owner::class], 'name' => 'SearchResult']],
    )]
    public function search(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'featured',
        returns: ['union' => ['Owner' => Owner::class, 'Pet' => Pet::class], 'name' => 'SearchResult'],
    )]
    public function featured(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'status',
        returns: ['nullable' => ['enum' => ['AVAILABLE', 'SOLD'], 'name' => 'Status']],
    )]
    public function status(): void {}
}
