<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

enum Status: string
{
    case Available = 'AVAILABLE';
    case Sold = 'SOLD';
}

#[BidirektSchema]
final class PetArgs
{
    #[BidirektField]
    public string $id;
}

#[BidirektSchema]
final class AdoptArgs
{
    #[BidirektField]
    public string $petId;
}

#[BidirektSchema]
final class ReviewsArgs
{
    #[BidirektField]
    public int $first;
}

#[BidirektSchema]
final class Review
{
    #[BidirektField]
    public int $stars;
}

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public ?string $name;

    #[BidirektField]
    public Status $status;

    #[BidirektGraphqlField(scalar: 'DateTime', optional: true)]
    public DateTimeImmutable $bornAt;

    /** @var list<Review> */
    #[BidirektGraphqlField(arguments: ReviewsArgs::class)]
    public array $reviews;
}

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'adoptPet', arguments: AdoptArgs::class, returns: Pet::class)]
    public function adopt(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pets', returns: [Pet::class])]
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'petCount', returns: 'integer')]
    public function pets(): void {}

    #[BidirektGraphqlConsumer(
        provider: 'petstore_api',
        query: 'pet',
        arguments: PetArgs::class,
        returns: ['nullable' => Pet::class, 'name' => 'MaybePet'],
    )]
    public function pet(): void {}
}
