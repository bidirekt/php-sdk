<?php

enum Status: string
{
    case Available = 'AVAILABLE';
    case Sold = 'SOLD';
}

/** @bidirekt schema */
final class PetArgs
{
    /** @bidirekt field */
    public string $id;
}

/** @bidirekt schema */
final class AdoptArgs
{
    /** @bidirekt field */
    public string $petId;
}

/** @bidirekt schema */
final class ReviewsArgs
{
    /** @bidirekt field */
    public int $first;
}

/** @bidirekt schema */
final class Review
{
    /** @bidirekt field */
    public int $stars;
}

/** @bidirekt schema */
final class Pet
{
    /** @bidirekt field */
    public string $name;

    /** @bidirekt field */
    public Status $status;

    /** @bidirekt graphql field scalar=DateTime optional=true */
    public DateTimeImmutable $bornAt;

    /**
     * @bidirekt graphql field arguments=ReviewsArgs
     * @var list<Review>
     */
    public array $reviews;
}

/**
 * @bidirekt graphql consumes petstore_api mutation adoptPet
 * @bidirekt arguments AdoptArgs
 * @bidirekt returns Pet
 */
function adopt(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query pets
 * @bidirekt returns Pet[]
 */
function pets(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query petCount
 * @bidirekt returns integer
 */
function petCount(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt arguments PetArgs
 * @bidirekt returns Pet? as MaybePet
 */
function pet(): void
{
}
