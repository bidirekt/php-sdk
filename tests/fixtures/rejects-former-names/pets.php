<?php

namespace App;

use Bidirekt\PhpSdk\BidirektConsumer;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

final class PetController
{
    #[BidirektProvider(method: 'GET', path: '/pets', responses: [200 => Pet::class])]
    public function list(): void {}

    #[BidirektConsumer(provider: 'owners', method: 'GET', path: '/owners/*', responses: [200 => null])]
    public function owner(): void {}

    #[\Bidirekt\PhpSdk\BidirektProvider(method: 'GET', path: '/pets/*', responses: [200 => Pet::class])]
    public function find(): void {}
}

/**
 * @bidirekt provides DELETE /pets/*
 * @bidirekt response 204
 */
function remove(): void
{
}

/**
 * @bidirekt consumes payments POST /charges
 * @bidirekt response 201
 */
function charge(): void
{
}
