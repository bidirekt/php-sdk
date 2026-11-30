<?php

use Bidirekt\PhpSdk\BidirektGraphqlConsumer;

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'closedAt',
        returns: ['nullable' => ['scalar' => 'DateTime', 'name' => 'Instant']],
    )]
    public function closedAt(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'visits',
        returns: ['list' => ['scalar' => 'DateTime', 'name' => 'Instant']],
    )]
    public function visits(): void {}
}
