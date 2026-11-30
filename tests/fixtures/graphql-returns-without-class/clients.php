<?php

use Bidirekt\PhpSdk\BidirektGraphqlConsumer;

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'deletePet', returns: 'boolean')]
    public function deletePet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'tags', returns: 'string[]')]
    public function tags(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'now', returns: ['scalar' => 'DateTime'])]
    public function now(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'status', returns: ['enum' => ['AVAILABLE', 'SOLD'], 'name' => 'Status'])]
    public function status(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'petCount', returns: ['nullable' => 'integer'])]
    public function petCount(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'visits', returns: ['list' => ['scalar' => 'DateTime'], 'nullableItems' => true])]
    public function visits(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'closedAt', returns: ['nullable' => ['scalar' => 'DateTime'], 'name' => 'InstantOrNull'])]
    public function closedAt(): void {}
}
