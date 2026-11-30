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
        returns: ['union' => ['Pet' => Pet::class, 'Owner' => Owner::class], 'name' => 'SearchResult'],
    )]
    public function featured(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'lookup',
        returns: ['nullable' => ['union' => ['Pet' => Pet::class, 'Owner' => Owner::class], 'name' => 'SearchResult']],
    )]
    public function lookup(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'recent',
        returns: ['list' => ['union' => ['Pet' => Pet::class, 'Owner' => Owner::class], 'name' => 'SearchResult'], 'nullable' => true],
    )]
    public function recent(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'history',
        returns: ['list' => ['union' => ['Pet' => Pet::class, 'Owner' => Owner::class], 'name' => 'SearchResult'], 'nullableItems' => true],
    )]
    public function history(): void {}
}
