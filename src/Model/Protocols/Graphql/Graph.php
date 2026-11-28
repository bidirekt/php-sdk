<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\SourceLocation;

/**
 * The federated graph the service is a subgraph of.
 */
final class Graph
{
    public function __construct(
        public string $name,
        public SourceLocation $location,
    ) {}
}
