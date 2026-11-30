<?php

$pets = $app
    /** @Bidirekt rest provides GET /pets */
    ->get('/pets');

$toys = $app
    /**
     * @bidirektprovides GET /toys
     */
    ->get('/toys');

$owners = $app
    /** Read by @bidirekt/php-sdk, like @Bidirekt tags. */
    ->get('/owners');

$people = $app
    /** @BidirektRestProvider is an attribute. */
    ->get('/people');

/**
 * @bidirekt rest provides GET /owners
 * @bidirekt response 200
 */
function listOwners(): void {}
