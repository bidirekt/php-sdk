<?php

/** @bidirekt schema */
final class Pet
{
    /** @bidirekt field */
    public string $name;
}

/**
 * @bidirekt graphql consumes petstore_api pet
 * @bidirekt returns Pet
 */
function missingKind(): void
{
}

/**
 * @bidirekt graphql provides query pet
 * @bidirekt returns Pet
 */
function provides(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query pets
 */
function withoutReturns(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query namedPet
 * @bidirekt returns Pet as MaybePet
 */
function namedSchema(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query status
 * @bidirekt returns enum:AVAILABLE|SOLD
 */
function unnamedEnum(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query brackets
 * @bidirekt returns Pet[][]
 */
function nestedList(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query search
 * @bidirekt arguments
 * @bidirekt returns Pet
 * @bidirekt returns Pet[]
 */
function emptyArguments(): void
{
}

/** @bidirekt returns Pet */
function withoutHandler(): void
{
}

/** @bidirekt graph */
final class WithoutGraphName
{
}

/** @bidirekt graph petstore_graph other_graph */
final class TwoGraphNames
{
}
