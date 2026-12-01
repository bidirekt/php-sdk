<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\SourceLocation;

/**
 * A field of the query or the mutation root that the service calls, from one handler or joined from every handler
 * that calls it.
 */
final class Operation
{
    /**
     * @param 'query'|'mutation' $kind
     * @param list<SchemaUse|null> $arguments null for a handler that sends no arguments
     * @param list<SchemaUse> $returns
     */
    public function __construct(
        public string $kind,
        public string $name,
        public array $arguments,
        public array $returns,
        public SourceLocation $location,
    ) {}
}
