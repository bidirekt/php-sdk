<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektGraphqlField(scalar: 'DateTime')]
    #[BidirektField]
    public string $bornAt;

    #[BidirektField(name: 'adopted_at')]
    #[BidirektGraphqlField(scalar: 'DateTime')]
    public string $adoptedAt;

    /** @bidirekt graphql field scalar=DateTime */
    #[BidirektField]
    public string $soldAt;
}
