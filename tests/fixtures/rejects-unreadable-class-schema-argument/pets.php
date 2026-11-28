<?php

namespace App;

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema(name: 'PetCard', fields: [
    new BidirektField('name', type: 'string', description: PHP_EOL),
])]
final class PetResource {}

#[BidirektSchema(fields: [
    new BidirektField('name', type: 'string', description: 'A ' . 'b'),
])]
final class Owner {}

#[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => 'PetCard'])]
function pets(): array { return []; }

#[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => PetResource::class])]
function pet(): array { return []; }

#[BidirektRestProvider(method: 'GET', path: '/owners', responses: [200 => Owner::class])]
function owners(): array { return []; }

/**
 * @bidirekt rest provides GET /cards
 * @bidirekt response 200 PetCard
 */
function cards(): array { return []; }
