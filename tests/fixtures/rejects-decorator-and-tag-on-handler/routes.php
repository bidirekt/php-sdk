<?php

use Bidirekt\PhpSdk\BidirektRestProvider;

/**
 * @bidirekt rest provides GET /toys
 * @bidirekt response 200
 */
$app->get('/toys', #[BidirektRestProvider(method: 'GET', path: '/toys', responses: [204 => null])] function ($request, $response) {
    return $response;
});

/**
 * @bidirekt rest provides DELETE /toys/*
 * @bidirekt response 204
 */
$app->delete(
    '/toys/{id}',
    #[BidirektRestProvider(method: 'DELETE', path: '/toys/*', responses: [204 => null])]
    fn ($request, $response) => $response,
);
