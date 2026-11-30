<?php

namespace App;

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet extends Base
{
    #[BidirektField]
    public string $name = '';
}

#[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => Pet::class])]
function listPets(): void {}
