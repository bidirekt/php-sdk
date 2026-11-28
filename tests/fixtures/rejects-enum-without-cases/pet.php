<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public PetStatus $status;

    #[BidirektField]
    public PetSize $size;

    #[BidirektField]
    public PetColor $color;

    #[BidirektField]
    public PetColor $otherColor;
}

#[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => Pet::class, 201 => PetColor::class])]
function listPets(): void {}
