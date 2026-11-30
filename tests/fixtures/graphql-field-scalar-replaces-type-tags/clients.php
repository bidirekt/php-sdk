<?php

/** @bidirekt schema */
final class Pet
{
    /** @bidirekt graphql field scalar=DateTime */
    public DateTimeImmutable $bornAt;

    /** @bidirekt graphql field scalar=DateTime */
    public mixed $adoptedAt;

    /** @bidirekt graphql field scalar=DateTime */
    public $vaccinatedAt;

    /** @bidirekt graphql field scalar=DateTime */
    public DateTimeImmutable|string $checkedAt;

    /**
     * @bidirekt graphql field scalar=DateTime
     * @var DateTimeImmutable[]
     */
    public array $visits;

    /** @bidirekt graphql field scalar=DateTime optional=true */
    public ?DateTimeImmutable $soldAt;
}

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt returns Pet
 */
function pet(): void
{
}
