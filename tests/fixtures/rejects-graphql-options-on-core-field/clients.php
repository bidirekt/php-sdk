<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class ReviewsArgs
{
    #[BidirektField]
    public int $first;
}

#[BidirektSchema]
final class Pet
{
    #[BidirektField(scalar: 'DateTime')]
    public string $bornAt;

    /** @var list<string> */
    #[BidirektField(arguments: ReviewsArgs::class)]
    public array $reviews;
}

#[BidirektSchema(name: 'Sitter', fields: [new BidirektField('bornAt', type: 'string', scalar: 'DateTime')])]
function sitter(): void
{
}

/** @bidirekt schema */
final class Owner
{
    /** @bidirekt field scalar=DateTime */
    public string $joinedAt;
}

/**
 * @bidirekt graphql consumes petstore_api query health
 * @bidirekt returns Health
 *
 * @bidirekt schema Health
 * @bidirekt field checkedAt type=string scalar=DateTime
 */
function health(): void
{
}
