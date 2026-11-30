<?php

use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektGraphqlField(description: 'Day of birth')]
    public DateTimeImmutable $birthDate;

    /** @bidirekt graphql field description="Day of adoption" */
    public DateTimeImmutable $adoptedAt;
}
