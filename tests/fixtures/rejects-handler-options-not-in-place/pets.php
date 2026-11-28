<?php

use Bidirekt\PhpSdk\BidirektRestConsumer;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class Pet
{
    #[BidirektField]
    public string $name;
}

const LIST_METHOD = 'GET';

final class PetsController
{
    #[BidirektRestProvider(method: LIST_METHOD, path: '/pets', responses: [200 => Pet::class])]
    public function list(): void {}

    #[BidirektRestProvider(method: 'GET', path: 7, responses: [200 => Pet::class])]
    public function find(): void {}

    #[BidirektRestProvider(method: 'POST', path: '/pets', responses: Pet::class)]
    public function create(): void {}

    #[BidirektRestProvider(method: 'DELETE', path: '/pets/*', responses: ['gone' => null])]
    public function remove(): void {}
}

final class ShelterClient
{
    #[BidirektRestConsumer(method: 'GET', path: '/residents', responses: [200 => Pet::class])]
    public function residents(): void {}
}
