<?php

namespace App\Legacy;

final class OwnerController
{
    #[BidirektProvider(method: 'GET', path: '/owners', responses: [200 => null])]
    public function list(): void {}
}
