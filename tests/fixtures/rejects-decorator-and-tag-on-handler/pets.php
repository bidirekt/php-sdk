<?php

use Bidirekt\PhpSdk\BidirektRestProvider;

final class PetsController
{
    /**
     * @bidirekt rest provides GET /pets
     * @bidirekt response 200
     */
    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [204 => null])]
    public function list(): void
    {
    }
}
