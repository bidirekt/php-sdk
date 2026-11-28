<?php

use Bidirekt\PhpSdk\BidirektRestConsumer;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema]
final class NewCharge
{
    #[BidirektField]
    public float $amount;
}

#[BidirektSchema]
final class RetriedCharge
{
    #[BidirektField]
    public string $chargeId;
}

final class CheckoutClient
{
    #[BidirektRestConsumer(provider: 'payments_api', method: 'POST', path: '/charges', request: NewCharge::class, responses: [201 => null])]
    public function charge(): void {}
}

final class RetryClient
{
    #[BidirektRestConsumer(provider: 'payments_api', method: 'POST', path: '/charges', request: RetriedCharge::class, responses: [201 => null])]
    public function retry(): void {}
}
