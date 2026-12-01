<?php

/** @bidirekt schema graphqlType=PetStatus */
enum Status: string
{
    case Available = 'AVAILABLE';
    case Sold = 'SOLD';
}

/** @bidirekt schema graphqlType=PetFilter */
final class Filter
{
    /** @bidirekt graphql field scalar=ID */
    public string $id;

    /** @bidirekt field */
    public Status $status;
}

/** @bidirekt schema */
final class PetArgs
{
    /** @bidirekt field */
    public Filter $filter;
}

/** @bidirekt schema graphqlType=Pet */
final class Pet
{
    /** @bidirekt graphql field scalar=String */
    public string $name;
}

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt arguments PetArgs
 * @bidirekt returns Pet
 */
function pet(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query petCount
 * @bidirekt returns scalar:Int
 */
function petCount(): void
{
}
