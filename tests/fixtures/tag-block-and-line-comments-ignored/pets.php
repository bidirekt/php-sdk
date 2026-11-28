<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

/*
 * @bidirekt rest provides GET /pets/*
 * @bidirekt response 200 Pet
 */
function findPet(): void
{
}

// @bidirekt rest provides GET /pets
// @bidirekt response 200 Pet
function listPets(): void
{
}

# @bidirekt rest provides DELETE /pets/*
# @bidirekt response 204
function deletePet(): void
{
}

/**
 * @bidirekt rest provides POST /pets
 * @bidirekt response 201 Pet
 */
function createPet(): void
{
}
