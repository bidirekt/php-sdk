<?php

use Bidirekt\PhpSdk\BidirektGraphqlConsumer;

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'status',
        returns: ['nullable' => ['enum' => ['AVAILABLE', 'SOLD'], 'name' => 'Status']],
    )]
    public function status(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'statuses',
        returns: ['list' => ['enum' => ['AVAILABLE', 'SOLD'], 'name' => 'Status']],
    )]
    public function statuses(): void {}
}
