<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema(graphqlType: '')]
final class Pet
{
    #[BidirektField]
    public string $name;
}

/** @bidirekt schema graphqlType=[Owner] */
final class Owner
{
    /** @bidirekt field */
    public string $name;
}
