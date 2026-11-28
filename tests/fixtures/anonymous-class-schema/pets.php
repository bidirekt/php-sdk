<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

$pet = new #[BidirektSchema(name: 'Pet')] class {
    #[BidirektField]
    public string $name;
};

$owner = new
/** @bidirekt schema name=Owner */
class {
    /** @bidirekt field type=string */
    public $name;
};

#[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => 'Pet'])]
function listPets(): void {}

/**
 * @bidirekt rest provides GET /owners
 * @bidirekt response 200 Owner
 */
function listOwners(): void {}
