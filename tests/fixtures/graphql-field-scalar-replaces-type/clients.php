<?php

use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektGraphqlField(scalar: 'DateTime')]
    public DateTimeImmutable $bornAt;

    #[BidirektGraphqlField(scalar: 'DateTime')]
    public mixed $adoptedAt;

    #[BidirektGraphqlField(scalar: 'DateTime')]
    public $vaccinatedAt;

    #[BidirektGraphqlField(scalar: 'DateTime')]
    public DateTimeImmutable|string $checkedAt;

    /** @var list<DateTimeImmutable> */
    #[BidirektGraphqlField(scalar: 'DateTime')]
    public array $visits;

    #[BidirektGraphqlField(scalar: 'DateTime', optional: true)]
    public ?DateTimeImmutable $soldAt;
}

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', returns: Pet::class)]
    public function pet(): void {}
}
