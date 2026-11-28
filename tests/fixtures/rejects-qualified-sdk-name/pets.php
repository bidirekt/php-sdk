<?php

namespace App;

#[Bidirekt\PhpSdk\BidirektSchema]
final class Pet
{
    #[PhpSdk\BidirektField]
    public string $name;
}

final class PetController
{
    #[Bidirekt\PhpSdk\BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => Pet::class])]
    public function show(): void {}

    #[\Bidirekt\PhpSdk\BidirektRestProvider(method: 'GET', path: '/health', responses: [200 => 'Health'])]
    #[\Bidirekt\PhpSdk\BidirektSchema(name: 'Health', fields: [
        new Bidirekt\PhpSdk\BidirektField('status', type: 'string'),
    ])]
    public function health(): void {}
}
