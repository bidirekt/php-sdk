<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

/**
 * @bidirekt rest consumes petstore_api GET /pets
 * @bidirekt returns Pet[]
 */
function restPets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt returns Pet
 * @bidirekt response 200 Pet
 */
function graphqlPet(): void
{
}

/**
 * @bidirekt rest consumes petstore_api GET /pets/*
 * @bidirekt graphql consumes petstore_api query pets
 * @bidirekt returns Pet[]
 */
function bothPets(): void
{
}

final class PetstoreClient
{
    /**
     * @bidirekt graphql consumes petstore_api query petCount
     * @bidirekt returns integer
     */
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'petCount', returns: 'integer')]
    public function petCount(): void {}
}
