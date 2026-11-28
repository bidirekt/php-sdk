<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\BidirektSchema;

final class HealthController
{
    #[BidirektRestProvider(method: 'GET', path: '/health', responses: [200 => null])]
    #[BidirektSchema(fields: [new BidirektField('status', type: 'string')])]
    public function health(): void {}
}

#[BidirektSchema(name: '', fields: [new BidirektField('ok', type: 'boolean')])]
function readiness(): void {}
