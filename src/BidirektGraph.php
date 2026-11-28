<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk;

use Attribute;

/**
 * The federated graph the service is a subgraph of.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class BidirektGraph
{
    public function __construct(
        public string $name,
    ) {}
}
