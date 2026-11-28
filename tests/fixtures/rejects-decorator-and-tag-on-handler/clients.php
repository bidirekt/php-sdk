<?php

use Bidirekt\PhpSdk\BidirektRestConsumer;

final class PaymentsClient
{
    /**
     * @bidirekt rest consumes payments_api POST /charges
     * @bidirekt response 402
     */
    #[BidirektRestConsumer(provider: 'payments_api', method: 'POST', path: '/charges', responses: [201 => null])]
    public function charge(): void
    {
    }
}
