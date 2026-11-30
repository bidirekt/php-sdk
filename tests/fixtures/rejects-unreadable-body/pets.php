<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

final class Owner
{
    public string $name;
}

enum Rank: int
{
    case First = 1;
}

final class PetsController
{
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => true])]
    public function find(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => [Pet::class, Pet::class]])]
    public function list(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets/featured', responses: [200 => ['items' => Pet::class, 'name' => 'Featured']])]
    public function featured(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets/*/owner', responses: [200 => Owner::class])]
    public function owner(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets/*/owners', responses: [200 => [Owner::class]])]
    public function owners(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets/*/rank', responses: [200 => Rank::class])]
    public function rank(): void {}

    #[BidirektRestProvider(method: 'GET', path: '/pets/*/tags', responses: [200 => [null]])]
    public function tags(): void {}

    #[BidirektRestProvider(method: 'POST', path: '/pets', request: '', responses: [201 => null])]
    public function create(): void {}
}
