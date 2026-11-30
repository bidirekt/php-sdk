<?php

namespace App;

use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema(name: 'Health', fields: [
    new BidirektField('status', type: 'string'),
])]
#[BidirektRestProvider(method: 'GET', path: '/health', responses: [200 => 'Health'])]
function health(): array { return []; }
