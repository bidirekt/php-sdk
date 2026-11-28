<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\ProtocolBlock;

/**
 * The operations a service consumes from one provider, or on the provides side the graph it is a subgraph of.
 */
final class GraphqlBlock implements ProtocolBlock
{
    /**
     * @param list<Operation> $operations
     */
    public function __construct(
        public array $operations = [],
        public ?Graph $graph = null,
    ) {}
}
