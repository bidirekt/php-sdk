<?php

use Bidirekt\PhpSdk\BidirektGraphqlConsumer;

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        mutation: 'deletePet',
        returns: ['type' => 'boolean', 'name' => 'Flag', 'description' => 'Deleted'],
    )]
    public function deletePet(): void {}
}
