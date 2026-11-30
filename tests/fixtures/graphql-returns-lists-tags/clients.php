<?php

/** @bidirekt schema */
final class Pet
{
    /** @bidirekt field */
    public string $name;
}

/**
 * @bidirekt graphql consumes petstore_api query pets
 * @bidirekt returns Pet[]
 */
function pets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query maybePets
 * @bidirekt returns Pet[]?
 */
function maybePets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query sparsePets
 * @bidirekt returns Pet?[]
 */
function sparsePets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query anyPets
 * @bidirekt returns Pet?[]?
 */
function anyPets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query featuredPets
 * @bidirekt returns Pet?[] as FeaturedPets
 */
function featuredPets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt returns Pet?
 */
function pet(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api mutation adoptPet
 * @bidirekt returns Pet?
 */
function adopt(): void
{
}
