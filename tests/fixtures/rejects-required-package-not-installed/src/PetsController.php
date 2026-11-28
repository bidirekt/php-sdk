<?php

namespace App;

use Bidirekt\PhpSdk\BidirektRestProvider;
use Fig\Http\Message\StatusCodeInterface as Status;

final class PetsController
{
    #[BidirektRestProvider(method: 'GET', path: '/pets/*', responses: [Status::STATUS_OK => Pet::class])]
    public function find(): void {}
}
