<?php

namespace App\Action;

use Bidirekt\PhpSdk\BidirektRestConsumer;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => null])]
final class ListPetsAction
{
    public function __invoke(): void {}
}

#[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [200 => null])]
final class ShowPetAction
{
    #[BidirektRestConsumer(provider: 'stock', method: 'GET', path: '/stock', responses: [200 => null])]
    public const STOCK = 'stock';

    public function __construct(
        #[BidirektRestProvider(method: 'GET', path: '/owners', responses: [200 => null])]
        private string $owner,
        #[BidirektSchema(name: 'Shown')]
        public string $shown,
    ) {}

    #[BidirektSchema(name: 'Show')]
    public string $show;

    public function __invoke(): void {}
}

#[BidirektField]
enum PetStatus: string
{
    #[BidirektRestProvider(method: 'GET', path: '/statuses', responses: [200 => null])]
    case Available = 'available';
}

#[BidirektRestProvider(method: 'DELETE', path: '/pets/*', responses: [204 => null])]
function deletePet(): void {}
